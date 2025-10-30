<?php
require_once __DIR__ . '/includes/bot.class.php'; // Load the bot class

class AIMLBot {
    private $bot;

    public function __construct() {
        $this->bot = new Bot();  // Instantiate the Bot class
        $this->bot->loadBot('default');  // Load the bot with the default folder
    }

    public function getBotResponse($input) {
        return $this->bot->ask($input);  // Get the response for the provided input
    }
}
?>
