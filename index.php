<?php
$responseHtml = '';

if (isset($_FILES['fitnotesFile']) && $_FILES['fitnotesFile']['error'] === UPLOAD_ERR_OK) {
    
    // --- 1. CONFIGURATION ---
    require 'config.php'; // This securely pulls in the key from your hidden file
    $apiUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . $apiKey;

    // --- 1.5 DATABASE CONNECTION ---
    $host = '127.0.0.1';
    $port = '3307';
    $db   = 'fitnotes_db';
    $user = 'root';
    $pass = ''; 
    $charset = 'utf8mb4';

    $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    try {
        $pdo = new PDO($dsn, $user, $pass, $options);
    } catch (\PDOException $e) {
        die('<div style="color:red; text-align:center;">Database connection failed: ' . $e->getMessage() . '</div>');
    }

    // --- 2. DATA PROCESSING & STORAGE ---
    $tmpFilePath = $_FILES['fitnotesFile']['tmp_name'];
    $workoutData = [];

    if (($handle = fopen($tmpFilePath, 'r')) !== false) {
        fgetcsv($handle, 1000, ','); // Skip header
        
        // Prepare the SQL insert statement outside the loop for efficiency
        $stmt = $pdo->prepare("INSERT INTO workouts (workout_date, exercise_name, category, weight, reps) VALUES (?, ?, ?, ?, ?)");

    while (($row = fgetcsv($handle, 1000, ',')) !== false) {
            // Check we have enough columns
            if (count($row) >= 6) { 
                
                // 1. Attempt to convert the first column into a timestamp
                $timestamp = strtotime($row[0]);
                
                // 2. THE BULLETPROOF CHECK: 
                // If it fails to convert, or returns a 1970/negative date, skip the row entirely!
                if ($timestamp === false || $timestamp <= 0) {
                    continue; 
                }
                
                // 3. Format the confirmed, valid date
                $dateFormatted = date('Y-m-d', $timestamp);
                
                $workoutData[] = [
                    'date'     => $dateFormatted,
                    'exercise' => $row[1],
                    'category' => $row[2],
                    'weight'   => $row[3],
                    'reps'     => $row[5]
                ];
                
                // Execute the insert into the database
                $stmt->execute([$dateFormatted, $row[1], $row[2], $row[3], $row[5]]);
            }
        }
        fclose($handle);
    }

    // --- CONVERT ONLY THE LAST 50 SETS FOR THE AI ---
    // This prevents the infinite loading screen by managing payload size
    $recentWorkouts = array_slice($workoutData, -50);
    $workoutJson = json_encode($recentWorkouts);

    // --- 3. GOOGLE GEMINI API CONNECTION ---
    $systemPrompt = "You are an expert strength and conditioning coach. Analyze the following recent workout data (provided in JSON format) covering exercises, weight, and reps. Provide concise, practical advice for the next training block, focusing on volume progression, consistency, and muscle balance.";
    
    $postData = [
        "contents" => [
            [
                "parts" => [
                    ["text" => $systemPrompt . "\n\nWorkout Data: " . $workoutJson]
                ]
            ]
        ]
    ];

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($postData));
    
    // SSL and Timeout Fixes
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);           

    $result = curl_exec($ch);
    
if(curl_errno($ch)){
        $responseHtml = '<div style="color:#ef4444; margin-top:20px;">cURL Error: ' . curl_error($ch) . '</div>';
    } else {
        $responseArr = json_decode($result, true);
        if (isset($responseArr['candidates'][0]['content']['parts'][0]['text'])) {
            $aiText = htmlspecialchars($responseArr['candidates'][0]['content']['parts'][0]['text']);
            $aiText = nl2br($aiText); 
            $responseHtml = '<div class="ai-response"><h3>Your AI Fitness Feedback</h3><p>' . $aiText . '</p></div>';
        } else {
            $responseHtml = '<div style="color:#ef4444; margin-top:20px;">Error parsing API response. Please try again.</div>';
        }
    }
    curl_close($ch);

  // --- 4. FETCH DATA FOR VISUALISATION ---
    
    // First, get every unique exercise you have ever done to populate the dropdown
    $exercisesStmt = $pdo->query("SELECT DISTINCT exercise_name FROM workouts ORDER BY exercise_name ASC");
    $allExercises = $exercisesStmt->fetchAll(PDO::FETCH_COLUMN);

    // Set a default exercise, but override it if the user selected something from the dropdown
    $exerciseToGraph = 'Seated Chest Press'; // The default
    if (isset($_POST['exerciseSelection'])) {
        $exerciseToGraph = $_POST['exerciseSelection'];
    }

    // Now query the data for whichever exercise was chosen
    $stmt = $pdo->prepare("
        SELECT workout_date, MAX(weight) as max_weight 
        FROM workouts 
        WHERE exercise_name = ? 
        GROUP BY workout_date 
        ORDER BY workout_date ASC
    ");
    $stmt->execute([$exerciseToGraph]);
    $chartData = $stmt->fetchAll();

    $dates = [];
    $weights = [];

    foreach ($chartData as $row) {
        $dates[] = $row['workout_date'];
        $weights[] = $row['max_weight'];
    }

    $datesJson = json_encode($dates);
    $weightsJson = json_encode($weights);
} 
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>FitNotes AI Analyser</title>
    <style>
        body { 
            font-family: sans-serif; 
            background-color: #0b1121; 
            color: #f8fafc; 
            display: flex; 
            flex-direction: column; 
            align-items: center; 
            margin-top: 50px; 
        }
        h1 { color: #38bdf8; text-align: center; margin-bottom: 5px; }
        .subtitle { text-align: center; color: #94a3b8; margin-bottom: 30px; }
        .container { 
            background-color: #1e293b; 
            padding: 30px; 
            border-radius: 8px; 
            max-width: 700px; 
            width: 100%; 
            box-shadow: 0 4px 6px rgba(0,0,0,0.3); 
        }
        .instructions { 
            background-color: #0f172a; 
            padding: 20px; 
            border-radius: 8px; 
            margin-bottom: 20px; 
            font-size: 0.95em; 
            line-height: 1.6;
        }
        .instructions h3 { color: #0ea5e9; margin-top: 0; }
        .upload-form { 
            display: flex; 
            flex-direction: column; 
            gap: 20px; 
            background-color: #0f172a;
            padding: 20px;
            border-radius: 8px;
            border: 1px dashed #334155;
        }
        input[type="file"] { color: #cbd5e1; }
        button { 
            background-color: #0ea5e9; 
            color: #0f172a; 
            border: none; 
            padding: 15px; 
            border-radius: 5px; 
            cursor: pointer; 
            font-weight: bold; 
            font-size: 1em;
        }
        button:hover { background-color: #0284c7; color: white; }
        .ai-response { 
            margin-top: 25px; 
            padding: 20px; 
            background-color: #334155; 
            border-radius: 8px; 
            line-height: 1.6;
        }
        .ai-response h3 { color: #38bdf8; margin-top: 0; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script> 
</head>
<body>
    <h1>FitNotes AI Analyser</h1>
    <p class="subtitle">Upload your workout history for an instant programming review</p>
    
    <div class="container">
        <div class="instructions">
            <h3>How to export your data:</h3>
            <ol>
                <li>Open the <strong>FitNotes</strong> app on your phone.</li>
                <li>Tap the <strong>Settings</strong> icon (three dots in the top right).</li>
                <li>Select <strong>Spreadsheet / CSV Export</strong>.</li>
                <li>Save the <code>.csv</code> file and transfer it to this computer.</li>
            </ol>
        </div>

        <form action="index.php" method="POST" enctype="multipart/form-data" class="upload-form">
            <input type="file" name="fitnotesFile" accept=".csv" required>
            <button type="submit">Analyse Workout Data</button>
        </form>

        <?php if (isset($datesJson) && isset($weightsJson)): ?>
            
            <form method="POST" action="index.php" style="margin-top: 25px; text-align: center;">
                <label for="exerciseSelection" style="color: #94a3b8; margin-right: 10px;">Select Exercise to Graph:</label>
                <select name="exerciseSelection" id="exerciseSelection" onchange="this.form.submit()" style="padding: 10px; border-radius: 5px; background-color: #0f172a; color: white; border: 1px solid #334155;">
                    <?php foreach ($allExercises as $ex): ?>
                        <option value="<?php echo htmlspecialchars($ex); ?>" <?php if ($ex === $exerciseToGraph) echo 'selected'; ?>>
                            <?php echo htmlspecialchars($ex); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>

            <div style="background-color: #334155; padding: 20px; border-radius: 8px; margin-top: 15px;">
                <canvas id="progressChart"></canvas>
            </div>
            
        <?php endif; ?>

        <?php echo $responseHtml; ?>
    </div>

    <?php if (isset($datesJson) && isset($weightsJson)): ?>
    <script>
        const chartDates = <?php echo $datesJson; ?>;
        const chartWeights = <?php echo $weightsJson; ?>;

        const ctx = document.getElementById('progressChart').getContext('2d');
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartDates,
                datasets: [{
                    // ==========================================
                    // STEP 3: THE DYNAMIC LABEL GOES HERE
                    // ==========================================
                    label: 'Max Weight (kg) - <?php echo $exerciseToGraph; ?>', 
                    data: chartWeights, 
                    borderColor: '#0ea5e9',
                    backgroundColor: 'rgba(14, 165, 233, 0.2)',
                    borderWidth: 2,
                    pointRadius: 3,
                    tension: 0.3 
                }]
            },
            options: {
                responsive: true,
                scales: {
                    y: {
                        beginAtZero: false 
                    }
                }
            }
        });
    </script>
    <?php endif; ?>
</body>
</html>