<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Coming Soon</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Rounded" />
    <style>
           @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap');

        :root {
            --primary-color: #47b4eb;
            --bg-light: #f6f7f8;
            --bg-dark: #111c21;
        }
        
        * {
            padding: 0;
            margin: 0;
            box-sizing: border-box;
        }

        html,
        body {
            height: 100%;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: "Plus Jakarta Sans", sans-serif;
            background-color: var(--bg-dark);
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .coming {
            display: flex;
            justify-content: center;
            align-items: center;
            flex-flow: column wrap;
            color: #f6f7f8
        }
        .coming-icon span {
            font-size: 50px;
        }
        .coming h5 {
            font-size: 1.5rem;
        }
        .coming p {
            margin-top: 10px;
            font-size: 1rem;
        }
        .coming-btn {
            margin-top: 20px;
        }
        .coming-btn a {
            display: inline-block;
            background-color: var(--primary-color);
            padding: 10px;
            border-radius: 20px;
            width: 200px;
            text-decoration: none;
            text-align: center;
            color: var(--bg-dark);
            transition: .3s;
            
        }
        .coming-btn a:hover {
           
        }
    </style>
</head>
<body>
    <div class="coming">
        <div class="coming-icon">
             <span class="material-symbols-rounded icon">schedule</span>
        </div>
         <h5> Coming Soon</h5>
    <p>We will notify you once this features is ready</p>
    <div class="coming-btn">
        <a href="dashboard.php">Go back</a>

    </div>
   
</body>
</html>