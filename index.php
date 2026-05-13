<?php

session_start(); 
$isPost = $_SERVER["REQUEST_METHOD"] === "POST";
$editBookId = $_POST['edit_id'] ?? $_GET['edit_id'] ?? null;
$editMode = !empty($editBookId);
$sort = $_GET['sort'] ?? '';
$search = $_GET['search'] ?? '';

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
        "pages" => 464,
        "image_url" => "https://m.media-amazon.com/images/I/81Rnac2Fq+L._AC_UF1000,1000_QL80_.jpg"
    ),

    array(
        "id" => 2,
        "title" => "Atomic Habits",
        "author" => "James Clear",
        "genre" => "Non-Fiction",
        "year" => 2018,
        "pages" => 320,
        "image_url" => "https://m.media-amazon.com/images/I/81kg51XRc1L._AC_UF1000,1000_QL80_.jpg"
    ),

    array(
        "id" => 3,
        "title" => "Sapiens",
        "author" => "Yuval Harari",
        "genre" => "History",
        "year" => 2011,
        "pages" => 498,
        "image_url" => "https://m.media-amazon.com/images/I/713jIoMO3UL._AC_UF1000,1000_QL80_.jpg"
    ),

    array(
        "id" => 4,
        "title" => "The Alchemist",
        "author" => "Paulo Coelho",
        "genre" => "Fiction",
        "year" => 1988,
        "pages" => 208,
        "image_url" => "https://m.media-amazon.com/images/S/compressed.photo.goodreads.com/books/1654371463i/18144590.jpg"
    ),

    
    array(
        "id" => 5,
        "title" => "Deep Work",
        "author" => "Cal Newport",
        "genre" => "Technology",
        "year" => 2016,
        "pages" => 304,
        "image_url" => "https://m.media-amazon.com/images/I/61zt25yYrCL._AC_UF1000,1000_QL80_DpWeblab_.jpg"
    )

);


$genres = array("Fiction", "Non-Fiction", "Science", "History", "Biography", "Technology");


/*
====================================================
📌 SESSION STORAGE 
====================================================
*/
if (!isset($_SESSION["books"])) {
    $_SESSION["books"] = $books;
}
$books = &$_SESSION["books"];

/*
====================================================
📌 ERROR + FORM STATE 
====================================================
*/
$errors = array();
$submittedData = [];

/*
====================================================
📌 EDIT MODE DETECTION
====================================================
*/

if(isset($_GET['edit_id'])){//parameter name passed in the URL to edited
    global $editBookId, $editMode;
    $editBookId = (int) $_GET['edit_id'];
    $bookFound = false;
    foreach($books as $book){
        if($editBookId === $book['id']){//check if the book is exsits
            $submittedData = $book;//to re-population the form fields 
            $editMode = true;//to change the button text for edit book
            $bookFound = true;
            break;
        }
    }
    if(!$bookFound){
        $errors['bookNotFound'] = 'Book not found.';
    }
    
}


/*
====================================================
📌 FORM HANDLING (ONLY ON POST)
====================================================
*/
if ($isPost) {

    // ================= DELETE BOOK =================
    if (isset($_POST['delete_id'])) {
        $deleteId = (int) $_POST['delete_id'];
        $books = array_filter($books, function($book) use ($deleteId) {
            return $book['id'] !== $deleteId;
        });
        $books = array_values($books); // re-index
        $_SESSION["books"] = $books;
        $_SESSION["success"] = "Book deleted successfully!";
        header("Location: index.php");
        exit();
    }

    //$submittedData: Always store sanitized POST values in $submittedData so the form can be re-populated on error
    //Sanitize first: Use trim() and htmlspecialchars() on every input before validation
    $submittedData = array(
        "title" => htmlspecialchars(trim($_POST["title"])),
        "author" => htmlspecialchars(trim($_POST["author"])),
        "genre" => htmlspecialchars(trim(string: $_POST["genre"])),
        "year" => htmlspecialchars(trim($_POST["year"])),
        "pages" => htmlspecialchars(trim($_POST["pages"])),
        "image_url" => htmlspecialchars(trim($_POST["image_url"]))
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
    }else if(count(explode(" ",$submittedData["author"])) < 2){//str_word_count($submittedData["author"])
        $errors["author"] = "Author must contain first and last name.";
    }

    //if the same book title and author is exists in the books array!!---to prevent from duplicate
    global $editBookId;
    foreach ($books as $book) {
        // Ignore current edited book
        if ($editMode && $book["id"] == $editBookId) {
            continue;
        }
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
    } elseif (!filter_var($submittedData["year"], FILTER_VALIDATE_INT)
        || strlen($submittedData["year"]) != 4 ||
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

    // image url validation
    if (!empty($submittedData["image_url"])) {

        if (
            !preg_match(
                "/\.(jpg|jpeg|png|gif)$/i",
                $submittedData["image_url"]
            )
        ) {
            $errors["image_url"] =
                "Image URL must end with jpg, jpeg, png, or gif.";
        }

    }

    /*
    ====================================================
    📌 SUCCESS CASE
    ====================================================
    */
    if(empty($errors)){//If $errors is empty:

        var_dump($editMode);
        if($editMode){//EDIT CASE
            updateBook($books, $editBookId, $submittedData);
            $_SESSION["success"] = "Book '{$submittedData['title']}' updated successfully!";
        }else{//ADD CASE
            addBook($books, $submittedData);
            $_SESSION["success"] = "Book '{$submittedData['title']}' added successfully!";
        }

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

function addBook(&$books, $submittedData) {
    $books[] = array(
        "id" => getNextBookId($books),
        "title" => $submittedData["title"],
        "author" => $submittedData["author"],
        "genre" => $submittedData["genre"],
        "year" => (int) $submittedData["year"],
        "pages" => (int) $submittedData["pages"],
        "image_url" => $submittedData["image_url"],
    );
}

function updateBook(&$books, $editBookId, $submittedData) {
    foreach ($books as &$book) {
        if ((int) $book["id"] === (int) $editBookId) {
            $book["title"] = $submittedData["title"];
            $book["author"] = $submittedData["author"];
            $book["genre"] = $submittedData["genre"];
            $book["year"] = (int) $submittedData["year"];
            $book["pages"] = (int) $submittedData["pages"];
            $book["image_url"] = $submittedData["image_url"];
            break;
        }
    }
}

?>

<!DOCTYPE html>
<html lang='ar'>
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

            <!--====================================== LEFT SIDE: FORM ====================================== -->
            <div class="col-md-4">

                <div class="card shadow-sm">

                    <div class="card-body">

                        <h4 class="card-title mb-4 text-center"><?= $editMode ? "Edit Book" : "Add Book" ?></h4>

                        <!--====================================== ALERTS ====================================== -->

                        <!-- BOOK NOT FOUND ALERT -->
                        <?php if (!empty($errors["bookNotFound"])): ?>
                            <div class="alert alert-danger">
                                <?= $errors["bookNotFound"] ?>
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                            </div>
                        <?php endif; ?>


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
                                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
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
                                <option value="<?= htmlspecialchars($genre) ?>"
                                 <?= ($submittedData['genre'] ?? '') === $genre ? 'selected' : '' ?>>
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

                    <div class="mb-3">

                        <label class="form-label">Cover Image URL</label>

                        <input type="text"
                            name="image_url"
                            class="form-control <?= ($isPost && isset($errors['image_url'])) ? 'is-invalid' : '' ?>"
                            value="<?= htmlspecialchars($submittedData['image_url'] ?? '') ?>">

                        <?php if ($isPost && isset($errors['image_url'])): ?>
                            <div class="invalid-feedback">
                                <?= $errors['image_url'] ?>
                            </div>
                        <?php endif; ?>

                    </div>

                   <input type="hidden" name="edit_id" value="<?= $editBookId ?? '' ?>">

                   <button type="submit" class="btn btn-primary w-100" name="submit" value="submit">
                        <?= $editMode ? "Update Book" : "Add Book" ?>
                   </button>

                </form>
                    </div>
                </div>
                


            </div>

            <!--====================================== RIGHT SIDE: TABLE ====================================== -->
            <div class="col-md-8">

                <h2>Book List</h2>

                <form method="get" class="mb-3">
                    <div class="input-group">
                        <input type="text" name="search" class="form-control" placeholder="Search by title or author..."
                            value="<?= htmlspecialchars($search) ?>">

                        <button type="submit" class="btn btn-primary">
                            Search
                        </button>
                    </div>
                </form>

                <table class="table table-striped table-hover table-bordered align-middle text-center">
                    <thead class="table-dark">
                        <tr>
                            <th>
                                <a href="?sort=id&search=<?= urlencode($search) ?>" 
                                class="text-white text-decoration-none">
                                    ID
                                </a>
                            </th>
                            <th>Cover</th>
                            <th>
                                <a href="?sort=title&search=<?= urlencode($search) ?>" class="text-white text-decoration-none">
                                    Title
                                </a>
                            </th>
                            <th>
                                <a href="?sort=author&search=<?= urlencode($search) ?>" class="text-white text-decoration-none">
                                    Author
                                </a>
                            </th>
                            <th>
                                <a href="?sort=genre&search=<?= urlencode($search) ?>" class="text-white text-decoration-none">
                                    Genre
                                </a>
                            </th>
                            <th>
                                <a href="?sort=year&search=<?= urlencode($search) ?>" class="text-white text-decoration-none">
                                    Year
                                </a>
                            </th>
                            <th>
                                <a href="?sort=pages&search=<?= urlencode($search) ?>" class="text-white text-decoration-none">
                                    Pages
                                </a>
                            </th>
                            <th>Actions</th>
                        </tr>
                    </thead>


                    <tbody>

                        <?php
                        $filteredBooks = [];
                        foreach ($books as $book) {
                            if (empty($search) || stripos($book['title'], $search) !== false
                                || stripos($book['author'], $search) !== false) {$filteredBooks[] = $book;}
                        }
                        if (!empty($sort)) {
                            $allowedSorts = ["id", "title", "author", "genre", "year", "pages"];

                            if (in_array($sort, $allowedSorts)) {

                                usort($filteredBooks, function($a, $b) use ($sort) {

                                    if ($sort === "title" || $sort === "author" || $sort === "genre") {
                                        return strcmp($a[$sort], $b[$sort]);
                                    }

                                    return $a[$sort] <=> $b[$sort];

                                });

                            }
                        }
                        ?>

                        <?php foreach($filteredBooks as $book): ?>
                            <tr>
                                <td><?= htmlspecialchars($book["id"]) ?></td>
                                <td>
                                    <img src="<?= htmlspecialchars($book['image_url']) ?>"
                                        width="60"
                                        height="90"
                                        class="img-thumbnail">
                                </td>
                                <td><?= htmlspecialchars($book["title"]) ?></td>
                                <td><?= htmlspecialchars($book["author"]) ?></td>
                                <td><?= htmlspecialchars($book["genre"]) ?></td>
                                <td><?= htmlspecialchars($book["year"]) ?></td>
                                <td><?= htmlspecialchars($book["pages"]) ?></td>
                                <td class="align-middle">

                                    <!-- Edit -->
                                    <a href="?edit_id=<?= $book['id'] ?>"
                                    class="btn btn-warning btn-sm">
                                        Edit
                                    </a>

                                    <!-- Delete -->
                                    <form method="post" style="display:inline;">
                                        <input type="hidden" name="delete_id" value="<?= $book['id'] ?>">
                                        <button 
                                            type="button"
                                            class="btn btn-danger btn-sm"
                                            data-bs-toggle="modal"
                                            data-bs-target="#deleteModal<?= $book['id'] ?>">
                                            Delete
                                        </button>

                                        <!-- Delete Modal -->
                                        <div class="modal fade" id="deleteModal<?= $book['id'] ?>" tabindex="-1">

                                            <div class="modal-dialog">

                                                <div class="modal-content">

                                                    <!-- Header -->
                                                    <div class="modal-header">
                                                        <h5 class="modal-title">Delete Book</h5>

                                                        <button type="button"
                                                                class="btn-close"
                                                                data-bs-dismiss="modal">
                                                        </button>
                                                    </div>

                                                    <!-- Body -->
                                                    <div class="modal-body">
                                                        Are you sure you want to delete
                                                        <strong><?= htmlspecialchars($book['title']) ?></strong> ?
                                                    </div>

                                                    <!-- Footer -->
                                                    <div class="modal-footer">

                                                        <button type="button"
                                                                class="btn btn-secondary"
                                                                data-bs-dismiss="modal">
                                                            Cancel
                                                        </button>

                                                        <!-- REAL DELETE FORM -->
                                                        <form method="post">

                                                            <input type="hidden"
                                                                name="delete_id"
                                                                value="<?= $book['id'] ?>">

                                                            <button type="submit"
                                                                    class="btn btn-danger">
                                                                Delete
                                                            </button>

                                                        </form>

                                                    </div>

                                                </div>

                                            </div>

                                        </div>
                                    </form>

                                </td>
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

