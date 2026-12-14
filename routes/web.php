<?php

foreach (glob(__DIR__.'/features/*.php') as $file) {
    require $file;
}
