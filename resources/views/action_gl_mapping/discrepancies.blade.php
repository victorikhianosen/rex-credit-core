<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Discrepancies</title>
</head>

<body>
  <form action="/admin/compare" method="POST" enctype="multipart/form-data">
    @csrf
    <input type="file" name="file1" required>
    <input type="file" name="file2" required>
    <button type="submit">Compare</button>
  </form>

  @if(count($discrepancies)>0)

  <h1>Discrepancies Between Files</h1>
  <table border="1">
    <thead>
      <tr>
        @foreach (array_keys($discrepancies->first() ?? []) as $key)
        <th>{{ $key }}</th>
        @endforeach
      </tr>
    </thead>
    <tbody>
      @forelse ($discrepancies as $discrepancy)
      <tr>
        @foreach ($discrepancy as $value)
        <td>{{ $value }}</td>
        @endforeach
      </tr>
      @empty
      <tr>
        <td colspan="100%">No discrepancies found</td>
      </tr>
      @endforelse
    </tbody>
  </table>
    
  @endif
</body>

</html>