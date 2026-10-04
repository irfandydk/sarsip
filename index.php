<?php
// File: index.php (Front Controller)

$page = isset($_GET['page']) ? $_GET['page'] : 'landing';
$action = isset($_GET['action']) ? $_GET['action'] : '';

// 1. Route to Controllers / Actions
if(!empty($action)){
    $controller_path = "controllers/{$action}.php";
    if(file_exists($controller_path)){
        require_once $controller_path;
        exit;
    } else {
        die("Action '$action' not found.");
    }
}

// 2. Route to Views
if(!empty($page)){
    if($page == 'login') {
        $page = 'landing';
    }
    
    $view_path = "views/{$page}.php";
    if(file_exists($view_path)){
        require_once $view_path;
    } else {
        echo "<h1>404 Not Found</h1>";
        echo "<p>Page '$page' does not exist.</p>";
    }
}
?>
