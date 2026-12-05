<?php

return [
    'inputContainer' => '<fieldset class="mb-1 input {{type}}{{required}}">{{content}}</fieldset>',
    'inputContainerError' => '<fieldset class="mb-1 input {{type}}{{required}} error">{{content}}{{error}}</fieldset>',
    'label' => '<label{{attrs}} class="form-label">{{text}}{{help}}</label>',

    'error' => '<div class="invalid-feedback">{{content}}</div>',
    'errorList' => '{{content}}',
    'errorItem' => '{{text}}; ',
    'errorClass' => 'is-invalid',

    'checkboxFormGroup' => '<div class="form-check">{{label}}{{help}}</div>',
    'checkboxWrapper' => '<div class="form-check">{{label}}{{help}}</div>',
];
