<?php

use yii\db\Migration;

/**
 * Handles the creation of table `task_log`.
 */
class m210101_000005_create_task_log_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%task_log}}', [
            'id' => $this->primaryKey(),
            'task_id' => $this->integer()->notNull(),
            'user_id' => $this->integer()->null(),
            'operation' => $this->string(50)->notNull(), // create, update, delete
            'changes' => $this->text()->null(),
            'created_at' => $this->dateTime()->defaultExpression('CURRENT_TIMESTAMP'),
        ]);

        // FK task_id
        $this->addForeignKey(
            'fk_tasklog_task',
            '{{%task_log}}',
            'task_id',
            '{{%task}}',
            'id',
            'CASCADE'
        );

        // FK user_id
        $this->addForeignKey(
            'fk_tasklog_user',
            '{{%task_log}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk_tasklog_task', '{{%task_log}}');
        $this->dropForeignKey('fk_tasklog_user', '{{%task_log}}');
        $this->dropTable('{{%task_log}}');
    }
}