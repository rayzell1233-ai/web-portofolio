<?php

$data = [
    [1, 2, 3, 4],
    [3, 4, 5, 6],
    [6, 7, 8, 9]

    ];

for ($i=0; $i < count($data) ; $i++) {
    for ($j=0; $j < count($data[$i]) ; $j++) {
            echo $data [$i][$j];
    }
    echo "<br>";
}

?>