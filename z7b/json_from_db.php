<?php
require __DIR__.'/sse.php';
require __DIR__.'/format.php';
sse_stream(function () { return measurement_event('json'); });
