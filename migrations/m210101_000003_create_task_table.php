<?php

use yii\db\Migration;

/**
 * Handles the creation of table `task`.
 */
class m210101_000003_create_task_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%task}}', [
            'id' => $this->primaryKey(),
            'title' => $this->string(255)->notNull(),
            'description' => $this->text(),
            'status' => "ENUM('pending','in_progress','completed') NOT NULL DEFAULT 'pending'",
            'priority' => "ENUM('low','medium','high') NOT NULL DEFAULT 'medium'",
            'due_date' => $this->date()->null(),
            'assigned_to' => $this->integer()->null(),
            'metadata' => $this->json()->null(),
            'version' => $this->integer()->defaultValue(0),
            'deleted_at' => $this->dateTime()->null(),
            'created_at' => $this->dateTime()->defaultExpression('CURRENT_TIMESTAMP'),
            'updated_at' => $this->dateTime()->defaultExpression('CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP'),
        ]);

        // FK to user
        $this->addForeignKey(
            'fk_task_user',
            '{{%task}}',
            'assigned_to',
            '{{%user}}',
            'id',
            'SET NULL',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk_task_user', '{{%task}}');
        $this->dropTable('{{%task}}');
    }
}