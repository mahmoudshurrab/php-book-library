<?php

session_start(); 
$isPost = $_SERVER["REQUEST_METHOD"] === "POST";


/*
====================================================
📌 DATA SOURCE
====================================================
*/

$books = array(

    array(
        "id" => 1,
        "title" => "Clean Code",
        "author" => "Robert Martin",
        "genre" => "Technology",
        "year" => 2008,
        "pages" => 464
    ),

    array(
        "id" => 2,
        "title" => "Atomic Habits",
        "author" => "James Clear",
        "genre" => "Non-Fiction",
        "year" => 2018,
        "pages" => 320
    ),

    array(
        "id" => 3,
        "title" => "Sapiens",
        "author" => "Yuval Harari",
        "genre" => "History",
        "year" => 2011,
        "pages" => 498
    ),

    array(
        "id" => 4,
        "title" => "The Alchemist",
        "author" => "Paulo Coelho",
        "genre" => "Fiction",
        "year" => 1988,
        "pages" => 208
    ),

    
    array(
        "id" => 5,
        "title" => "Deep Work",
        "author" => "Cal Newport",
        "genre" => "Technology",
        "year" => 2016,
        "pages" => 304
    )

);

$genres = array("Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology");

/*
====================================================
📌 ERROR + FORM STATE 
====================================================
*/
$errors = array();
$submittedData = [];


/*
====================================================
📌 FORM HANDLING (ONLY ON POST)
====================================================
*/
if ($isPost) {

    //$submittedData: Always store sanitized POST values in $submittedData so the form can be re-populated on error
    //Sanitize first: Use trim() and htmlspecialchars() on every input before validation
    $submittedData = array(
        "title" => htmlspecialchars(trim($_POST["title"])),
        "author" => htmlspecialchars(trim($_POST["author"])),
        "genre" => htmlspecialchars(trim(string: $_POST["genre"])),
        "year" => htmlspecialchars(trim($_POST["year"])),
        "pages" => htmlspecialchars(trim($_POST["pages"])),
    );


    /*
    ====================================================
    📌 VALIDATION RULES
    ====================================================
    */
    //title rules: Required. Length must be between 3 and 120 characters.
    if(empty($submittedData["title"])) {
        $errors["title"] = "Title is required.";
    }else if(strlen($submittedData["title"]) < 3  || strlen($submittedData["title"]) > 120){
        $errors["title"] = "Title must be between 3 and 120 characters.";
    }

    //author rules: Required. Must contain at least two words (first + last name).
    if(empty($submittedData["author"])){
        $errors["author"] = "Author is required.";
    }else if(str_word_count($submittedData["author"]) < 2){
        $errors["author"] = "Author must contain first and last name.";
    }

    //if the same book title and author is exists in the books array!!---to prevent from duplicate
    foreach ($books as $book) {

    if (strtolower($book["title"]) === strtolower($submittedData["title"])
        &&
        strtolower($book["author"]) === strtolower($submittedData["author"])
    ) {
        $errors["title"] = "This book already exists for the same author.";
        break;
    }

    }

    //genre rules: Required. Must be a value that exists in the $genres array. Validate using
    if(empty($submittedData["genre"])){
        $errors["genre"] = "Genre is required.";
    }else if(!in_array($submittedData["genre"], $genres)){
        $errors["genre"] = "Invalid genre selected.";
    }

    //year rules: Required. Must be a 4-digit integer between 1000 and current year (use date("Y"))
    $currentYear = date("Y");

    if (empty($submittedData["year"])) {
        $errors["year"] = "Year is required.";
    } elseif (!filter_var($submittedData["year"], FILTER_VALIDATE_INT) || strlen($submittedData["year"]) != 4 ||
        (int) $submittedData["year"] < 1000 ||
        (int) $submittedData["year"] > $currentYear
    ) {
        $errors["year"] = "Enter a valid 4-digit year.";
    }


    //pages rules: Required. Must be a positive integer greater than 0.
    if (empty($submittedData["pages"])) {
        $errors["pages"] = "Pages is required.";
    } elseif (!is_numeric($submittedData["pages"]) || (int)$submittedData["pages"] < 1) {
        $errors["pages"] = "Pages must be a positive integer.";
    }


    /*
    ====================================================
    📌 SUCCESS CASE
    ====================================================
    */
    if(empty($errors)){//If $errors is empty:

        $books[] = array(//push to $books
            "id" => getNextBookId($books),
            "title" => $submittedData["title"],
            "author" => $submittedData["author"],
            "genre" => $submittedData["genre"],
            "year" => (int) $submittedData["year"],
            "pages" => (int) $submittedData["pages"],
        );

        //$_SESSION["success"] message, to store the message temp on server and show it after refresh** to prevent re-submission POST on refresh,
        $_SESSION["success"] = "Book '{$submittedData['title']}' added successfully!";
        $submittedData = [];//after success, emptying the array from values,**clear $submittedData
        header("Location: index.php");//re-load the page** redirect with header() 
        exit();//after all stop the script
    }
    
}

?>

<?php
/*
====================================================
📌 HELPER FUNCTION
====================================================
*/
function getNextBookId($books) {
    $maxId = 0;
    foreach ($books as $book) {
        if ($book["id"] > $maxId) {
            $maxId = $book["id"];
        }
    }
    return $maxId + 1;
}
?>

<!DOCTYPE html>
<html lang='en'>
<head>
	<meta charset='utf-8'>
	<meta name='viewport' content='width=device-width, initial-scale=1'>
	<title>Book Library</title>
	<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
    
    <div class="container py-4"> <!-- margin top 3, margin bottom 4 from page -->

        <h1 class="text-center mb-4">📚 Personal Book Library System</h1>
        <div class="row">

            <!-- Left Side : Form -->
            <div class="col-md-5">

                <div class="card shadow-sm">

                    <div class="card-body">

                        <h4 class="card-title mb-4 text-center">Add Book Form</h4>

                        <!-- SUCCESS ALERT -->
                        <?php if (isset($_SESSION["success"])): ?>
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                <?= $_SESSION["success"] ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>

                            <?php unset($_SESSION["success"]); ?>
                        <?php endif; ?>

                        <!-- GENERAL ALERT -->
                        <?php if ($isPost && !empty($errors)): ?>
                            <div class="alert alert-danger">
                                Please fix the errors below before submitting.
                            </div>
                        <?php endif; ?>
                        <form method="post" action="<?php echo htmlspecialchars($_SERVER['PHP_SELF']); ?>">

                    <div class="mb-3">
                        <label class="form-label">Book Title</label>
                        <input type="text" name="title" 
                        class="form-control  <?= ($isPost && isset($errors['title'])) ? 'is-invalid' : '' ?>" 
                        value="<?= htmlspecialchars($submittedData['title'] ?? '') ?>" >

                        <?php if ($isPost && isset($errors['title'])): ?>
                            <div class="invalid-feedback">
                                <?= $errors['title'] ?>
                            </div>
                        <?php endif; ?>
                   </div>

                    <div class="mb-3">
                        <label class="form-label">Book Author</label>
                        <input type="text" name="author" 
                        class="form-control <?= ($isPost && isset($errors['author'])) ? 'is-invalid' : '' ?>" 
                        value="<?= htmlspecialchars($submittedData['author'] ?? '') ?>">

                        <?php if ($isPost && isset($errors['author'])): ?>
                            <div class="invalid-feedback">
                                <?= $errors['author'] ?>
                            </div>
                        <?php endif; ?>
                   </div>

                    <div class="mb-3">
                        <label class="form-label">Genre</label>
                        <select class="form-select <?= ($isPost && isset($errors['genre'])) ? 'is-invalid' : '' ?>"
                        name="genre">
                            <?php foreach($genres as $genre): ?>
                                <option value="<?= htmlspecialchars($genre) ?>" <?= ($submittedData['genre'] ?? '') === $genre ? 'selected' : '' ?>>
                                <?= $genre ?>
                            </option>
                            <?php endforeach; ?>    
                        </select>

                        <?php if ($isPost && isset($errors['genre'])): ?>
                            <div class="invalid-feedback d-block">
                                <?= $errors['genre'] ?>
                            </div>
                        <?php endif; ?>
                   </div>
                   
                    <div class="mb-3">
                        <label class="form-label">Year</label>
                        <input type="text" name="year" 
                        class="form-control <?= ($isPost && isset($errors['year'])) ? 'is-invalid' : '' ?>" 
                        value="<?= htmlspecialchars($submittedData['year'] ?? '') ?>">

                        <?php if ($isPost && isset($errors['year'])): ?>
                            <div class="invalid-feedback">
                                <?= $errors['year'] ?>
                            </div>
                        <?php endif; ?>
                   </div>

                    <div class="mb-3">
                        <label class="form-label">Pages</label>
                        <input type="text" name="pages" 
                        class="form-control <?= ($isPost && isset($errors['pages'])) ? 'is-invalid' : '' ?>" 
                        value="<?= htmlspecialchars($submittedData['pages'] ?? '') ?>" >

                        <?php if ($isPost && isset($errors['pages'])): ?>
                            <div class="invalid-feedback">
                                <?= $errors['pages'] ?>
                            </div>
                        <?php endif; ?>
                   </div>

                   <button type="submit" class="btn btn-primary w-100" name="submit" value="submit">
                        Add Book
                   </button>

                </form>
                    </div>
                </div>
                


            </div>

            <!-- Right Side : Table -->
            <div class="col-md-7">

                <h2>Book List</h2>
                <table class="table table-striped table-hover table-bordered align-middle text-center">
                    <thead class="table-dark">
                        <tr>
                            <th>ID</th>
                            <th>Title</th>
                            <th>Author</th>
                            <th>Genre</th>
                            <th>Year</th>
                            <th>Pages</th>
                        </tr>
                    </thead>


                    <tbody>
                        <?php foreach($books as $book): ?>
                            <tr>
                                <td><?= htmlspecialchars($book["id"]) ?></td>
                                <td><?= htmlspecialchars($book["title"]) ?></td>
                                <td><?= htmlspecialchars($book["author"]) ?></td>
                                <td><?= htmlspecialchars($book["genre"]) ?></td>
                                <td><?= htmlspecialchars($book["year"]) ?></td>
                                <td><?= htmlspecialchars($book["pages"]) ?></td>
                            </tr>
                        <?php endforeach; ?>    
                    </tbody>

                </table>
            </div>

        </div>

    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>

