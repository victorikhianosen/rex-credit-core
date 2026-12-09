<!-- resources/views/read.blade.php -->

<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <title>Document</title>
</head>

<body style="margin:0">
  <!-- <h1>{{ ucfirst($type) }}</h1> -->
  <div style="padding: 30px 90px; background: aliceblue; margin: 0;">
    {!! ($content) !!} <!-- Safely display content with line breaks -->
  </div>
</body>

</html>