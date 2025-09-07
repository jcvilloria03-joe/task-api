<?php
namespace tests\api;

use common\models\User;
use common\models\Task;

class TaskControllerCest
{
    public function createAndViewTask(ApiTester $I)
    {
        // login as user #1
        $I->amLoggedInAs(User::findOne(1));

        // create task
        $task = [
            'title' => 'API Test Task',
            'status' => 'pending',
            'priority' => 'high',
        ];
        $I->sendPost('/tasks', $task);
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['title' => 'API Test Task']);
        $id = $I->grabDataFromResponseByJsonPath('$.id')[0];

        // view task
        $I->sendGet("/tasks/{$id}");
        $I->seeResponseCodeIs(200);
        $I->seeResponseContainsJson(['title' => 'API Test Task']);
    }

    public function filteringAndPagination(ApiTester $I)
    {
        $I->sendGet('/tasks', ['status' => 'pending', 'limit' => 5]);
        $I->seeResponseCodeIs(200);
        $items = $I->grabDataFromResponseByJsonPath('$.items')[0];
        $I->assertLessThanOrEqual(5, count($items));
    }

    public function softDeleteAndRestore(ApiTester $I)
    {
        // grab a task
        $task = Task::find()->one();

        // delete task
        $I->sendDelete("/tasks/{$task->id}");
        $I->seeResponseCodeIs(200);

        // check deleted_at is set
        $deletedTask = Task::findWithDeleted()->where(['id' => $task->id])->one();
        $I->assertNotNull($deletedTask->deleted_at, 'deleted_at should be set');

        // restore task
        $I->sendPatch("/tasks/{$task->id}/restore");
        $I->seeResponseCodeIs(200);

        // check deleted_at is null
        $restoredTask = Task::findOne($task->id);
        $I->assertNull($restoredTask->deleted_at, 'deleted_at should be null after restore');
    }
}