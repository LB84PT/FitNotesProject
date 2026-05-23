# FitNotes AI Analyser 🏋️‍♂️🤖

A dynamic web application that bridges the gap between local fitness tracking and cloud-based AI processing. 

This tool allows users to upload raw `.csv` workout exports from the popular FitNotes mobile app and processes the data through a custom PHP backend. It structures the local data into JSON payloads and securely interfaces with the Google Gemini AI API to generate highly personalized, actionable programming advice based on historical lifting trends.

## Features
* **Automated Data Parsing:** Extracts and cleans unformatted CSV spreadsheet data.
* **Intelligent Data Structuring:** Converts flat workout logs into machine-readable JSON arrays for accurate AI analysis.
* **Live API Integration:** Uses PHP cURL to establish secure, authenticated connections to external LLMs (Google Gemini 2.5 Flash).
* **Responsive Dashboard UI:** Presents the raw markdown AI feedback in a clean, styled, and responsive web interface.

## Tech Stack
* **Backend:** PHP 8
* **Frontend:** HTML5, CSS3 (Native CSS variables and flexbox layout)
* **Data Formatting:** CSV, JSON
* **External APIs:** Google Gemini API (RESTful POST requests)

## How to Run Locally
To run this project on a local XAMPP/WAMP environment, you must provide your own API key.

1. Clone this repository to your local server directory.
2. Create a file named `config.php` in the root directory.
3. Add your Gemini API key to the configuration file:
```php
   <?php
   $apiKey = 'YOUR_API_KEY_HERE';
   ?>
