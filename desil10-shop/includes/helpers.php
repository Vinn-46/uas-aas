<?php
function current_user_name() {
    return isset($_SESSION['name']) ? $_SESSION['name'] : 'Guest';
}

function risk_badge($text) {
    return '<span class="badge">' . $text . '</span>';
}
?>
