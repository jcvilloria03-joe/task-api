<?php

use yii\db\Migration;

/**
 * Handles the creation of table `tag`.
 */
class m210101_000002_create_tag_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%tag}}', [
            'id' => $this->primaryKey(),
            'name' => $this->string(100)->notNull()->unique(),
            'color' => $this->string(20)->null(),
        ]);
    }

    public function safeDown()
    {
        $this->dropTable('{{%tag}}');
    }
}