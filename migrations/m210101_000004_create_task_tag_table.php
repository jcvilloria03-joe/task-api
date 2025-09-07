<?php

use yii\db\Migration;

/**
 * Handles the creation of pivot table `task_tag`.
 */
class m210101_000004_create_task_tag_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%task_tag}}', [
            'task_id' => $this->integer()->notNull(),
            'tag_id' => $this->integer()->notNull(),
        ]);

        $this->addPrimaryKey('pk_task_tag', '{{%task_tag}}', ['task_id', 'tag_id']);

        // FK task_id → task.id
        $this->addForeignKey(
            'fk_tasktag_task',
            '{{%task_tag}}',
            'task_id',
            '{{%task}}',
            'id',
            'CASCADE'
        );

        // FK tag_id → tag.id
        $this->addForeignKey(
            'fk_tasktag_tag',
            '{{%task_tag}}',
            'tag_id',
            '{{%tag}}',
            'id',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk_tasktag_task', '{{%task_tag}}');
        $this->dropForeignKey('fk_tasktag_tag', '{{%task_tag}}');
        $this->dropTable('{{%task_tag}}');
    }
}