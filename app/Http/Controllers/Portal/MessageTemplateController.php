<?php

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\AuthController;
use App\Models\Portal\MessageTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MessageTemplateController extends AuthController
{
    public function __invoke(Request $request)
    {
        $title = 'Template Pesan Undangan';
        $constant = [
            'placeholders' => [
                '{nama}' => 'Nama penerima', '{nim}' => 'NIM alumni', '{prodi}' => 'Program studi', '{tahun_lulus}' => 'Tahun lulus',
                '{alumni}' => 'Nama alumni (survei pengguna)', '{perusahaan}' => 'Nama instansi', '{periode}' => 'Nama periode survei',
                '{batas}' => 'Batas pengisian', '{link}' => 'Tautan survei unik', '{kampus}' => 'Nama kampus', '{unit}' => 'Unit pengelola',
            ],
        ];
        $vue = "<message-template-page :title='" . json_encode($title) . "' :constant='" . e(json_encode($constant)) . "' />";

        return response()->view('layouts.antd', compact('vue', 'title'));
    }

    public function read(Request $request)
    {
        if ($request->req === 'table') {
            $data = MessageTemplate::query()
                ->with(['creator', 'updater'])
                ->when($request->search, fn ($q) => $q->where('name', 'like', "%{$request->search}%"))
                ->orderBy('key')
                ->paginate($this->per_page());

            return response()->json(['models' => $data]);
        }

        abort(404);
    }

    public function write(Request $request)
    {
        if ($request->req === 'write') {
            $this->validate($request, [
                'key' => 'required|string|max:60|unique:message_templates,key,' . ($request->id ?? 'NULL') . ',id,deleted_at,NULL',
                'name' => 'required|string|max:255',
                'channel' => 'required|in:email,whatsapp',
                'subject' => 'required_if:channel,email|nullable|string|max:255',
                'body' => 'required|string',
                'is_active' => 'required|boolean',
            ], [
                'key.required' => 'Kunci template wajib diisi.',
                'key.unique' => 'Kunci template sudah digunakan.',
                'name.required' => 'Nama template wajib diisi.',
                'subject.required_if' => 'Subjek wajib diisi untuk template email.',
                'body.required' => 'Isi pesan wajib diisi.',
            ]);

            $data = MessageTemplate::find($request->id) ?? new MessageTemplate;
            $data->fill($request->only(['key', 'name', 'channel', 'subject', 'body', 'is_active']));
            DB::transaction(fn () => $data->save());

            return response()->json(true);
        }

        if ($request->req === 'delete') {
            MessageTemplate::findOrFail($request->id)->delete();

            return response()->json(true);
        }

        abort(404);
    }
}
