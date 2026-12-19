@include('errors.page', [
    'code' => 429,
    'title' => __('Too many attempts'),
    'text' => $exception->getMessage() ?: __('Please wait a few minutes and try again.'),
])
