<?php /* Include just before </body>. Requires config.php to be loaded. */ ?>
<link rel="stylesheet" href="<?= asset('css/chatbot.css') ?>">
<div id="pc-chat" data-endpoint="chat.php" data-csrf="<?= e(csrf_token()) ?>"></div>
<script src="<?= asset('js/chatbot.js') ?>" defer></script>
