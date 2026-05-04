```php
<?php
session_start();


$books = [
    ["id"=>1,"title"=>"Clean Code","author"=>"Robert Martin","genre"=>"Technology","year"=>2008,"pages"=>464],
    ["id"=>2,"title"=>"1984","author"=>"George Orwell","genre"=>"Fiction","year"=>1949,"pages"=>328],
    ["id"=>3,"title"=>"Sapiens","author"=>"Yuval Noah","genre"=>"History","year"=>2011,"pages"=>498],
];

$genres = ["Fiction","Non-Fiction","Science","History","Biography","Technology"];

$errors = [];
$submittedData = [];

// EDIT MODE
$editMode = false;
$editBook = null;

if(isset($_GET["edit_id"])){
    $editMode = true;
    $id = $_GET["edit_id"];

    foreach($books as $b){
        if($b["id"] == $id){
            $editBook = $b;
        }
    }
}

// POST
if($_SERVER["REQUEST_METHOD"] === "POST"){

    // DELETE
    if(isset($_POST["delete_id"])){
        $id = $_POST["delete_id"];
        $books = array_values(array_filter($books,function($b) use ($id){
            return $b["id"] != $id;
        }));
    }

    // ADD / UPDATE
    else{
        $title = trim($_POST["title"]);
        $author = trim($_POST["author"]);
        $genre = $_POST["genre"];
        $year = $_POST["year"];
        $pages = $_POST["pages"];

        $submittedData = $_POST;

        // VALIDATION
        if($title == "" || strlen($title) < 3) $errors["title"] = "Title too short";
        if($author == "" || str_word_count($author) < 2) $errors["author"] = "Enter full name";
        if(!in_array($genre,$genres)) $errors["genre"] = "Invalid genre";
        if($year < 1000 || $year > date("Y")) $errors["year"] = "Invalid year";
        if($pages <= 0) $errors["pages"] = "Invalid pages";

        if(empty($errors)){

            // UPDATE
            if(isset($_POST["edit_id"])){
                foreach($books as &$b){
                    if($b["id"] == $_POST["edit_id"]){
                        $b["title"] = $title;
                        $b["author"] = $author;
                        $b["genre"] = $genre;
                        $b["year"] = $year;
                        $b["pages"] = $pages;
                    }
                }
                $_SESSION["success"] = "Updated successfully";
            }

            // ADD
            else{
                $maxId = 0;
                foreach($books as $b){
                    if($b["id"] > $maxId) $maxId = $b["id"];
                }

                $books[] = [
                    "id"=>$maxId+1,
                    "title"=>$title,
                    "author"=>$author,
                    "genre"=>$genre,
                    "year"=>$year,
                    "pages"=>$pages
                ];

                $_SESSION["success"] = "Added successfully";
            }

            header("Location: index.php");
            exit();
        }
    }
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Library</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body>
<div class="container mt-4">
<div class="row">

<!-- FORM -->
<div class="col-md-4">

<?php if(isset($_SESSION["success"])): ?>
<div class="alert alert-success">
<?= $_SESSION["success"]; unset($_SESSION["success"]); ?>
</div>
<?php endif; ?>

<?php if(!empty($errors)): ?>
<div class="alert alert-danger">Fix errors</div>
<?php endif; ?>

<form method="POST">

<?php if($editMode): ?>
<input type="hidden" name="edit_id" value="<?= $editBook["id"] ?>">
<?php endif; ?>

<div class="mb-3">
<label>Title</label>
<input name="title" class="form-control <?= isset($errors["title"])?"is-invalid":"" ?>"
value="<?= $submittedData["title"] ?? ($editBook["title"] ?? "") ?>">
<div class="invalid-feedback"><?= $errors["title"] ?? "" ?></div>
</div>

<div class="mb-3">
<label>Author</label>
<input name="author" class="form-control <?= isset($errors["author"])?"is-invalid":"" ?>"
value="<?= $submittedData["author"] ?? ($editBook["author"] ?? "") ?>">
<div class="invalid-feedback"><?= $errors["author"] ?? "" ?></div>
</div>

<div class="mb-3">
<label>Genre</label>
<select name="genre" class="form-control">
<?php foreach($genres as $g): ?>
<option <?= (($submittedData["genre"] ?? $editBook["genre"] ?? "")==$g)?"selected":"" ?>>
<?= $g ?>
</option>
<?php endforeach; ?>
</select>
</div>

<div class="mb-3">
<label>Year</label>
<input type="number" name="year" class="form-control <?= isset($errors["year"])?"is-invalid":"" ?>"
value="<?= $submittedData["year"] ?? ($editBook["year"] ?? "") ?>">
<div class="invalid-feedback"><?= $errors["year"] ?? "" ?></div>
</div>

<div class="mb-3">
<label>Pages</label>
<input type="number" name="pages" class="form-control <?= isset($errors["pages"])?"is-invalid":"" ?>"
value="<?= $submittedData["pages"] ?? ($editBook["pages"] ?? "") ?>">
<div class="invalid-feedback"><?= $errors["pages"] ?? "" ?></div>
</div>

<button class="btn btn-primary">
<?= $editMode ? "Update Book" : "Add Book" ?>
</button>

</form>
</div>

<!-- TABLE -->
<div class="col-md-8">

<table class="table table-striped table-bordered">
<tr>
<th>#</th><th>Title</th><th>Author</th><th>Genre</th><th>Year</th><th>Pages</th><th>Action</th>
</tr>

<?php foreach($books as $b): ?>
<tr>
<td><?= $b["id"] ?></td>
<td><?= htmlspecialchars($b["title"]) ?></td>
<td><?= htmlspecialchars($b["author"]) ?></td>
<td><?= $b["genre"] ?></td>
<td><?= $b["year"] ?></td>
<td><?= $b["pages"] ?></td>
<td>

<a href="?edit_id=<?= $b["id"] ?>" class="btn btn-warning btn-sm">Edit</a>

<button class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $b["id"] ?>">
Delete
</button>

</td>
</tr>

<!-- MODAL -->
<div class="modal fade" id="deleteModal<?= $b["id"] ?>" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">

      <div class="modal-header">
        <h5 class="modal-title">Confirm Delete</h5>
      </div>

      <div class="modal-body">
        Are you sure you want to delete this book?
      </div>

      <div class="modal-footer">
        <button class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>

        <form method="POST">
            <input type="hidden" name="delete_id" value="<?= $b["id"] ?>">
            <button class="btn btn-danger">Delete</button>
        </form>
      </div>

    </div>
  </div>
</div>

<?php endforeach; ?>

</table>

</div>

</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
```
