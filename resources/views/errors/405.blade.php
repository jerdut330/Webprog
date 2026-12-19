@include('errors.page', [
    'code' => 405,
    'title' => __('This link doesn’t work that way'),
    'text' => __('This address only accepts a form submission. Use the button on the page instead.'),
])
