<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\File\Exception\FileException;

class AttachmentFiles
{
    private const TYPES = 'jpg,jpeg,png,gif,webp,bmp,avif,pdf,doc,docx,xls,xlsx,csv';

    public function save(Request $request, array $fields, string $directory, callable $persist, bool $required = false)
    {
        $rules = [];
        foreach ($fields as $field) {
            $rules[$field] = 'nullable|array';
            $rules[$field.'.*'] = 'required|file|mimes:'.self::TYPES.',txt';
        }
        $request->validate($rules);
        $files = [];
        foreach ($fields as $field) {
            foreach ($request->file($field, []) ?? [] as $upload) {
                if (!in_array(strtolower($upload->getClientOriginalExtension()), explode(',', self::TYPES), true)) {
                    throw ValidationException::withMessages([$field => 'Choose an image, PDF, Word, Excel, or CSV file.']);
                }
                $files[$field][] = $upload;
            }
        }
        if (!$files && $required) {
            throw ValidationException::withMessages([$fields[0] => 'Choose at least one attachment.']);
        }

        $written = [];
        try {
            $names = [];
            foreach ($files as $field => $uploads) {
                foreach ($uploads as $upload) {
                    $stem = preg_replace('/[^\pL\pN _-]/u', '-', pathinfo($upload->getClientOriginalName(), PATHINFO_FILENAME));
                    $name = bin2hex(random_bytes(8)).'-'.mb_substr($stem ?: 'attachment', 0, 50)
                        .'.'.strtolower($upload->getClientOriginalExtension());
                    $written[] = $this->write($upload, $directory, $name);
                    $names[$field][] = $name;
                }
            }
            return DB::transaction(function () use ($persist, $names) {
                return $persist($names);
            });
        } catch (\Throwable $failure) {
            if ($written) {
                File::delete($written);
            }
            if ($failure instanceof FileException) {
                report($failure);
                throw ValidationException::withMessages([$field ?? $fields[0] => 'The attachment could not be saved. Try uploading it again.']);
            }
            throw $failure;
        }
    }

    private function write(\Illuminate\Http\UploadedFile $upload, string $directory, string $name): string
    {
        $destinations = [$directory];
        if ($directory === public_path('storage/issue_hse')) {
            $destinations[] = storage_path('app/hse-attachments');
        }

        foreach ($destinations as $destination) {
            try {
                if (!File::isDirectory($destination) && !File::makeDirectory($destination, 0755, true, true) && !File::isDirectory($destination)) {
                    throw new FileException('Could not create the attachment directory.');
                }
                $upload->move($destination, $name);
                return $destination.DIRECTORY_SEPARATOR.$name;
            } catch (FileException $failure) {
                if ($destination === end($destinations)) {
                    throw $failure;
                }
            }
        }
        throw new FileException('No attachment storage directory was available.');
    }

    public function append(Request $request, string $directory, array $destinations, array $record, callable $verify): int
    {
        return $this->save($request, array_keys($destinations), public_path('storage/'.$directory),
            function (array $names) use ($destinations, $record, $verify) {
                $verify();
                $count = 0;
                foreach ($names as $field => $files) {
                    [$table, $column] = $destinations[$field];
                    DB::table($table)->insert(array_map(function ($file) use ($column, $record) {
                        return $record + [$column => $file];
                    }, $files));
                    $count += count($files);
                }
                return $count;
            }, true);
    }
}
