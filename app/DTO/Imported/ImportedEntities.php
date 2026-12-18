<?php

namespace App\Imports;

use App\Models\Pedido;
use App\Models\DetallePedido;
use App\Models\User;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Illuminate\Support\Facades\DB;

enum Headings: string
{
    case Tag = 'tags';
}

class ImportedEntites implements ToCollection, WithHeadingRow, WithChunkReading
{
    public function chunkSize(): int
    {
        return 500;
    }

    public function collection(Collection $rows)
    {

        foreach ($rows as $row) {

            $tags = explode(',', $rows['tags']);

            $work = [
                'title' => $row['title'],
                'category' => $row['category'],
                'medium' => $row['medium'],
                'publish_date' => $row['publish_date'],
                'synopsis' => $row['synopsis'],
            ];

            $author = [
                'name' => $row['author']
            ];


            

           
        }

        $data = [
            'work' => $work,
            'author' => $author,
            'tags' => $tags
        ];

        return new Collection($data);
    }
}
