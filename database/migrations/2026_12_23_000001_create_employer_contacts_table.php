<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('employer_contacts')) {
            Schema::create('employer_contacts', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('employer_id')->index();
                $table->string('name');
                $table->string('position')->nullable();
                $table->string('field')->nullable()->comment('bidang / bagian, mis. Keperawatan');
                $table->string('email', 150)->nullable();
                $table->string('phone', 30)->nullable();
                $table->boolean('is_primary')->default(false);
                $table->timestamps();
                $table->softDeletes();
            });

            // pindahkan kontak tunggal yang sudah ada menjadi contact person utama
            DB::table('employers')->whereNull('deleted_at')
                ->where(fn ($q) => $q->whereNotNull('contact_name')->orWhereNotNull('email')->orWhereNotNull('phone'))
                ->orderBy('id')->each(function ($e) {
                    DB::table('employer_contacts')->insert([
                        'employer_id' => $e->id,
                        'name' => $e->contact_name ?: 'Pimpinan ' . $e->company_name,
                        'position' => $e->contact_position,
                        'email' => $e->email,
                        'phone' => $e->phone,
                        'is_primary' => true,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                });
        }

        if (! Schema::hasColumn('invitations', 'employer_contact_id')) {
            Schema::table('invitations', function (Blueprint $table) {
                $table->unsignedBigInteger('employer_contact_id')->nullable()->after('employer_id');
            });

            // undangan lama diarahkan ke contact person utama instansinya
            DB::table('invitations')->where('target', 'employer')->whereNotNull('employer_id')->orderBy('id')->each(function ($i) {
                $cid = DB::table('employer_contacts')->where('employer_id', $i->employer_id)->where('is_primary', true)->value('id');
                if ($cid) {
                    DB::table('invitations')->where('id', $i->id)->update(['employer_contact_id' => $cid]);
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('invitations', 'employer_contact_id')) {
            Schema::table('invitations', fn (Blueprint $t) => $t->dropColumn('employer_contact_id'));
        }
        Schema::dropIfExists('employer_contacts');
    }
};
