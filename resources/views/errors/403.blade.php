@include('errors.page', [
    'code' => 403,
    'title' => __('Not allowed'),
    'text' => $exception->getMessage() ?: __('You don’t have permission to do this.'),
])
