<?php
$hash = '$2y$10$RfuS9rDmYuyOvB5cv.9Un.DGHhzwo2WbjRI6ByZqCy6oV1o1KmArm';
var_dump(password_verify('password123', $hash));