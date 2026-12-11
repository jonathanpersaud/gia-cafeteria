@props(['action', 'value' => '', 'placeholder' => 'Name, student ID or family ID'])
<form method="GET" action="{{ $action }}" class="search">
    <input type="search" name="q" value="{{ $value }}" placeholder="{{ $placeholder }}" aria-label="Search students" autofocus>
    <button type="submit" class="btn">Search</button>
</form>
