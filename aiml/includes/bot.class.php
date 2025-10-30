<?php
class Bot {
    private $responses = []; // Store patterns and responses

    public function loadBot($name) {
        // Load the AIML files from the 'default' folder
        $aimlPath = __DIR__ . '/../bots/' . $name . '/aiml/';
        $files = glob($aimlPath . '*.xml'); // Get all .xml files in the folder

        foreach ($files as $file) {
            $xml = simplexml_load_file($file);  // Load the AIML file
            foreach ($xml->category as $category) {
                $pattern = strtoupper(trim((string) $category->pattern));  // Read pattern in uppercase
                $template = trim((string) $category->template);  // Read response template
                $this->responses[$pattern] = $template;  // Store the pattern and template in the responses array
            }
        }
    }

    public function ask($input) {
        $input = strtoupper(trim($input));  // Convert input to uppercase for matching
        // Return the template if the pattern is found, else return a default response
        return isset($this->responses[$input]) ? $this->responses[$input] : "Sorry, I don't understand.";
    }
}
?>
