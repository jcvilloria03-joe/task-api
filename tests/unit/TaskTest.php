<?php
namespace tests\unit;

use app\models\Task;

class TaskTest extends \Codeception\Test\Unit
{
    public function testValidation()
    {
        $task = new Task();
        $this->assertFalse($task->validate());

        $task->title = 'Valid Task';
        $task->status = 'pending';
        $task->priority = 'high';
        $task->due_date = date('Y-m-d', strtotime('+1 day'));
        $this->assertTrue($task->validate());
    }

    public function testOptimisticLock()
    {
        $task = new Task(['title' => 'Lock Test', 'status' => 'pending', 'priority' => 'low']);
        $task->save();

        $t1 = Task::findOne($task->id);
        $t2 = Task::findOne($task->id);

        $t1->title = 'First Update';
        $t1->save();

        $t2->title = 'Second Update';
        $this->expectException(\yii\db\StaleObjectException::class);
        $t2->save();
    }

    public function testSoftDeleteAndRestore()
    {
        // 1. Create a task
    $task = new Task(['title'=>'Soft Delete', 'status'=>'pending','priority'=>'low']);
    $this->assertTrue($task->save(), 'Task should be saved');
    $originalVersion = $task->version;

    // 2. Soft delete using new method
    $this->assertTrue($task->softDeleteNow(), 'Task should be soft deleted');

    // fetch including deleted rows
    $deleted = Task::findWithDeleted()->where(['id' => $task->id])->one();
    $this->assertNotNull($deleted->deleted_at, 'deleted_at should be set');
    $this->assertGreaterThan(
        $originalVersion,
        $deleted->version,
        'Version should increment after soft delete'
    );

    $softDeletedVersion = $deleted->version;

    // 3. Restore
    $this->assertTrue($deleted->restore(), 'Task should be restored');

    // fetch again including deleted rows
    $restored = Task::findWithDeleted()->where(['id' => $task->id])->one();
    $this->assertNull($restored->deleted_at, 'deleted_at should be null after restore');
    $this->assertGreaterThan(
        $softDeletedVersion,
        $restored->version,
        'Version should increment after restore'
    );
    }
}
