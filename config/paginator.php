<?php

return [
    'nextActive' => '<li class="page-item"><a class="page-link" href="{{url}}" tabindex="-1" title="' . __('Next') . '">{{text}}</a></li>',
    'nextDisabled' => '<li class="page-item disabled"><span class="page-link">{{text}}</span></li>',

    'prevActive' => '<li class="page-item"><a class="page-link" href="{{url}}" tabindex="-1" title="' . __('Previous') . '">{{text}}</a></li>',
    'prevDisabled' => '<li class="page-item disabled"><span class="page-link">{{text}}</span></li>',

    'first' => '<li class="page-item"><a class="page-link" href="{{url}}" title="' . __('First') . '">{{text}}</a></li>',
    'last' => '<li class="page-item"><a class="page-link" href="{{url}}" title="' . __('Last') . '">{{text}}</a></li>',

    'number' => '<li class="page-item"><a class="page-link" href="{{url}}">{{text}}</a></li>',
    'current' => '<li class="page-item active"><span class="page-link">{{text}}</span></li>',
];
