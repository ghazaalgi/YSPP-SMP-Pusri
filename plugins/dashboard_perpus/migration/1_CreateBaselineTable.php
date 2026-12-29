<?php
class CreateBaselineTable extends \SLiMS\Migration\Migration
{
    public function up()
    {
        \SLiMS\DB::getInstance()->exec('CREATE TABLE IF NOT EXISTS lib_baseline (month CHAR(7) PRIMARY KEY, visits INT UNSIGNED NOT NULL, loans INT UNSIGNED NOT NULL)');
    }
    public function down()
    {
        \SLiMS\DB::getInstance()->exec('DROP TABLE IF EXISTS lib_baseline');
    }
}
