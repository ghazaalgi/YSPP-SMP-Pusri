<?php
/**
 * Migration: Create book_suggestion table
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, write to the Free Software
 * Foundation, Inc., 51 Franklin Street, Fifth Floor, Boston, MA  02110-1301  USA
 */

use SLiMS\Table\Schema;
use SLiMS\Table\Blueprint;

class CreateBookSuggestionTable extends \SLiMS\Migration\Migration
{
    /**
     * Membuat tabel book_suggestion saat plugin diaktifkan.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('book_suggestion', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';
            $table->autoIncrement('id');
            $table->string('member_id', 20)->notNull();
            $table->string('title', 255)->notNull();
            $table->string('author', 255)->nullable();
            $table->text('reason')->nullable();
            $table->enum('status', ['diajukan', 'disetujui', 'ditolak', 'tersedia'])->default('diajukan')->notNull();
            $table->text('admin_note')->nullable();
            $table->number('biblio_id', 11)->nullable();
            $table->number('reviewed_by', 11)->nullable();
            $table->datetime('created_at')->notNull();
            $table->datetime('updated_at')->notNull();
            $table->index('member_id');
            $table->index('status');
        });
    }

    /**
     * Menghapus tabel book_suggestion saat rollback migrasi.
     *
     * @return void
     */
    public function down()
    {
        Schema::drop('book_suggestion');
    }
}
