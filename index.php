<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>FitNotes AI Analyser</title>
    <style>
        :root {
            --bg-color: #0f172a;
            --card-bg: #1e293b;
            --accent-color: #38bdf8;
            --text-main: #f8fafc;
            --text-muted: #94a3b8;
            --border-color: #334155;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
            background-color: var(--bg-color);
            color: var(--text-main);
            margin: 0;
            padding: 2rem 1rem;
            display: flex;
            justify-content: center;
        }

        .container {
            width: 100%;
            max-width: 800px;
        }

        header {
            text-align: center;
            margin-bottom: 2.5rem;
        }

        h1 {
            font-size: 2.25rem;
            font-weight: 800;
            letter-spacing: -0.025em;
            margin-bottom: 0.5rem;
            background: linear-gradient(to right, #38bdf8, #818cf8);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
        }

        p.subtitle {
            color: var(--text-muted);
            margin: 0;
            font-size: 1.1rem;
        }

        .card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 6px -1px rgb(0 0 0 / 0.1), 0 2px 4px -2px rgb(0 0 0 / 0.1);
            margin-bottom: 2rem;
        }

        /* Instructions Styling */
        .instructions {
            background-color: var(--bg-color);
            border: 1px solid var(--border-color);
            border-radius: 8px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .instructions h3 {
            color: var(--accent-color);
            margin-top: 0;
            font-size: 1.1rem;
            margin-bottom: 0.75rem;
        }

        .instructions ol {
            color: var(--text-muted);
            margin: 0;
            padding-left: 1.25rem;
            line-height: 1.6;
        }

        .instructions code {
            background-color: var(--card-bg);
            padding: 0.2rem 0.4rem;
            border-radius: 4px;
            font-size: 0.9em;
            color: #e2e8f0;
        }

        /* Custom File Upload Styling */
        .upload-form {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
            align-items: center;
        }

        input[type="file"] {
            background: var(--bg-color);
            border: 2px dashed var(--border-color);
            padding: 1.5rem;
            border-radius: 8px;
            width: 100%;
            box-sizing: border-box;
            color: var(--text-muted);
            cursor: pointer;
            transition: border-color 0.2s ease;
        }

        input[type="file"]:hover {
            border-color: var(--accent-color);
        }

        button {
            background-color: var(--accent-color);
            color: #0f172a;
            font-weight: 600;
            border: none;
            padding: 0.75rem 2rem;
            border-radius: 6px;
            font-size: 1rem;
            cursor: pointer;
            transition: opacity 0.2s ease;
            width: 100%;
            max-width: 300px;
        }

        button:hover {
            opacity: 0.9;
        }

        /* Dashboard Output Styling */
        .feedback-content {
            line-height: 1.7;
            font-size: 1.05rem;
        }

        .feedback-content h3 {
            color: var(--accent-color);
            font-size: 1.4rem;
            margin-top: 2rem;
            margin-bottom: 1rem;
            border-bottom: 1px solid var(--border-color);
            padding-bottom: 0.5rem;
        }

        .feedback-content strong {
            color: #f43f5e;
        }

        .feedback-content ul {
            padding-left: 1.25rem;
            margin-bottom: 1.5rem;
        }

        .feedback-content li {
            margin-bottom: 0.5rem;
            color: #e2e8f0;
        }

        .error-box {
            border-left: 4px solid #f43f5e;
            background-color: rgba(244, 63, 94, 0.1);
            padding: 1rem;
            border-radius: 4px;
            color: #fda4af;
        }

        pre {
            background-color: var(--bg-color);
            padding: 1rem;
            border-radius: 6px;
            overflow-x: auto;
            border: 1px solid var(--border-color);
            font-size: 0.875rem;
        }
    </style>
</head>
<body>

    <div class="container">
        <header>
            <h1>FitNotes AI Analyser</h1>
            <p class="subtitle">Upload your workout history for an instant programming review</p>
        </header>
        
        <div class="card">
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
        </div>

        <?php
        if (isset($_FILES['fitnotesFile']) && $_FILES['fitnotesFile']['error'] === UPLOAD_ERR_OK) {
            
            // --- 1. CONFIGURATION ---
            // --- 1. CONFIGURATION ---
            require 'config.php'; // This securely pulls in the key from your hidden file
            $apiUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . $apiKey;
            
            // --- 2. DATA PROCESSING ---
            $tmpFilePath = $_FILES['fitnotesFile']['tmp_name'];
            $workoutData = [];

            if (($handle = fopen($tmpFilePath, 'r')) !== false) {
                fgetcsv($handle, 1000, ','); // Skip header
                while (($row = fgetcsv($handle, 1000, ',')) !== false) {
                    if (count($row) >= 6) {
                        $workoutData[] = [
                            'date'     => $row[0],
                            'exercise' => $row[1],
                            'category' => $row[2],
                            'weight'   => $row[3],
                            'reps'     => $row[5]
                        ];
                    }
                }
                fclose($handle);
            }
            
            $workoutJson = json_encode($workoutData);

            // --- 3. THE AI PROMPT ---
            $systemPrompt = "You are an expert fitness coach. Analyse the following workout data exported from FitNotes. Look for trends in volume progression, consistency, and potential muscle imbalances. Provide practical, concise advice for the user's next training block based on this data. Format your response cleanly using markdown headings and bullet points. Here is the workout data: " . $workoutJson;

            // --- 4. API CONNECTION ---
            $requestData = [
                "contents" => [
                    [
                        "parts" => [
                            ["text" => $systemPrompt]
                        ]
                    ]
                ]
            ];
            
            $jsonPayload = json_encode($requestData);

            $ch = curl_init($apiUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonPayload);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false); 

            $apiResponse = curl_exec($ch);
            curl_close($ch);

            // --- 5. DISPLAY RESULTS ---
            $responseData = json_decode($apiResponse, true);

            echo '<div class="card">';
            if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
                echo "<h2>Your AI Fitness Feedback</h2>";
                echo "<div class='feedback-content'>";
                
                $formattedText = htmlspecialchars($responseData['candidates'][0]['content']['parts'][0]['text']);
                
                $formattedText = preg_replace('/### (.*?)\n/', '<h3>$1</h3>', $formattedText);
                $formattedText = preg_replace('/\*\*(.*?)\*\*/', '<strong>$1</strong>', $formattedText);
                
                echo nl2br($formattedText);
                echo "</div>";
            } else {
                echo "<div class='error-box'>";
                echo "<h3>Error communicating with the API.</h3>";
                echo "<pre>" . htmlspecialchars($apiResponse) . "</pre>";
                echo "</div>";
            }
            echo '</div>';
        }
        ?>
    </div>

</body>
</html>