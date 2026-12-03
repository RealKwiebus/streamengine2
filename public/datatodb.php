<?php require_once(dirname(__DIR__) . "/JsonCRUD.php"); ?>
<?php $dataManager = new JsonCRUD('db/movies.json'); ?>
<?php
  
    if ($_SERVER['REQUEST_METHOD'] == 'POST') {
        
    $newItem = $dataManager->create(['name' => $_POST['name'], 'imdb_id' => $_POST['imdb_id'], 'year' => $_POST['year']]);
    echo $_POST['name'] . " has been added to the database.<br>";
    header( "refresh:2;url=admin.php" );
    }
    else {
        echo $_POST['name'] . " " . $_POST['imdb_id'] . " " . $_POST['year'] . " could not be added to the database.<br>";
        echo "Please try again.";
        echo "<br><a href='admin.php'>Go back</a>";
    }
?>