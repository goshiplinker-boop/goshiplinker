<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;

use Maatwebsite\Excel\Concerns\ToArray;

class OrderImport implements ToArray
{
    public function array(array $data)
    {
        return $data;
    }
}