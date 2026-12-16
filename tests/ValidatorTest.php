<?php

namespace Ava239\Validator\Tests;

use Ava239\Validator\Validator;
use PHPUnit\Framework\TestCase;

class ValidatorTest extends TestCase
{
    public function testCreate(): void
    {
        $validator = new Validator();

        $this->assertEquals(Validator::class, get_class($validator));
    }

    public function testString(): void
    {
        $v = new Validator();

        $schema = $v->string();

        $this->assertTrue($schema->isValid(''));
        $this->assertTrue($schema->isValid(null));

        $schema->required();

        $this->assertTrue($schema->isValid('what does the fox say'));
        $this->assertTrue($schema->isValid('hexlet'));
        $this->assertFalse($schema->isValid(null));
        $this->assertFalse($schema->isValid(''));

        $this->assertTrue($schema->maxLength(30)->isValid('what does'));
        $this->assertFalse($schema->minLength(5)->isValid('what'));
        $this->assertTrue($schema->isValid('what does'));

        $this->assertTrue($schema->contains('what')->isValid('what does the fox say'));
        $this->assertFalse($schema->contains('whatthe')->isValid('what does the fox say'));
    }

    public function testNumber(): void
    {
        $v = new Validator();

        $schema = $v->number();

        $this->assertTrue($schema->isValid(null));
        $this->assertFalse($schema->isValid(false));

        $this->assertTrue($schema->positive()->isValid(null));

        $schema->required();

        $this->assertFalse($schema->isValid(null));
        $this->assertTrue($schema->isValid(7));

        $this->assertTrue($schema->positive()->isValid(10));

        $schema->positive()->range(-5, 5);

        $this->assertFalse($schema->isValid(-3));
        $this->assertTrue($schema->isValid(5));
    }

    public function testArray(): void
    {
        $v = new Validator();

        $schema = $v->array();

        $this->assertTrue($schema->isValid([]));
        $this->assertTrue($schema->isValid(null));

        $schema->required();

        $this->assertFalse($schema->isValid(null));

        $this->assertTrue($schema->isValid([]));
        $this->assertTrue($schema->isValid(['hexlet']));

        $schema->sizeof(2);

        $this->assertFalse($schema->isValid(['hexlet']));
        $this->assertTrue($schema->isValid(['hexlet', 'code-basics']));
    }

    public function testShape(): void
    {
        $v = new Validator();

        $schema = $v->array();

        $schema->shape([
            'name' => $v->string()->required(),
            'age' => $v->number()->positive(),
        ]);

        $this->assertTrue($schema->isValid(['name' => 'kolya', 'age' => 100]));
        $this->assertTrue($schema->isValid(['name' => 'maya', 'age' => null]));
        $this->assertFalse($schema->isValid(['name' => '', 'age' => null]));
        $this->assertFalse($schema->isValid(['name' => 'ada', 'age' => -5]));
    }

    public function testCustom(): void
    {
        $v = new Validator();

        $fn = function ($value, $start) {
            return str_starts_with($value, $start);
        };
        $v->addValidator('string', 'startWith', $fn);

        $schema = $v->string()->test('startWith', 'H');
        $this->assertFalse($schema->isValid('exlet'));
        $this->assertTrue($schema->isValid('Hexlet'));

        $fn = function ($value, $min) {
            return $value >= $min;
        };
        $v->addValidator('number', 'min', $fn);

        $schema = $v->number()->test('min', 5);
        $this->assertFalse($schema->isValid(4));
        $this->assertTrue($schema->isValid(6));
    }

    public function testStringErrors(): void
    {
        $v = new Validator();
        $schema = $v->string();
        $this->assertEquals([], $schema->getErrors());

        $this->assertEquals(['valid' => 'is_string'], $schema->validate(1)->getErrors());

        $message = 'test message';

        $this->assertEquals(['required' => $message], $schema->required($message)->validate(null)->getErrors());

        $errors = $schema->required()->minLength(5)->contains('what', $message)->validate('1')->getErrors();
        $this->assertEquals(['contains' => $message], $errors);
    }

    public function testNumberErrors(): void
    {
        $v = new Validator();
        $schema = $v->number();

        $this->assertEquals(['valid' => 'is_number'], $schema->validate('x')->getErrors());

        $messages = ['test message', 'test message 2'];

        $this->assertEquals(['required' => $messages[0]], $schema->required($messages[0])->validate(null)->getErrors());

        $errors = $schema->required()->positive($messages[0])->range(-1, 0, $messages[1])->validate(-11)->getErrors();
        $this->assertEquals(['range' => $messages[1], 'positive' => $messages[0]], $errors);
    }

    public function testArrayErrors(): void
    {
        $v = new Validator();
        $schema = $v->array();

        $this->assertEquals(['valid' => 'is_array'], $schema->validate('x')->getErrors());

        $message = 'test message';
        $expected = ['sizeof' => $message];

        $this->assertEquals($expected, $schema->required()->sizeof(3, $message)->validate([])->getErrors());
    }

    public function testShapeErrors(): void
    {
        $v = new Validator();
        $schema = $v->array();

        $message = 'test';

        $schema->shape([
            'name' => $v->string()->required("name {$message}"),
            'age' => $v->number()->positive("age {$message}"),
            'surname' => $v->string()->required("surname {$message}"),
        ], $message);
        $expected = [
            '_' => $message,
            'name.required' => "name {$message}",
            'age.positive' => "age {$message}",
            'surname.required' => "surname {$message}",
        ];

        $this->assertEquals($expected, $schema->validate(['age' => -1])->getErrors());
    }

    public function testCustomErrors(): void
    {
        $v = new Validator();

        $fn = function ($value, $start) {
            return str_starts_with($value, $start);
        };
        $message = 'test msg {{name}}';
        $name = '77th';
        $expected = 'test msg 77th';
        $v->addValidator('string', 'startWith', $fn, $message);

        $schema = $v->string($name)->test('startWith', 'H');

        $this->assertEquals(['startWith' => $expected], $schema->validate('exlet')->getErrors());
    }

    public function testRecursiveShapeErrors(): void
    {
        $v = new Validator();
        $schema = $v->array();

        $message = 'test';

        $schema->shape([
            'name' => $v->string()->required("name {$message}"),
            'age' => $v->number()->positive("age {$message}"),
            'surname' => $v->string()->required("surname {$message}"),
            'passport' => $v->array()->required()->shape([
                'number' => $v->number()->required("number {$message}"),
                'series' => $v->number()->required("series {$message}"),
                'sub' => $v->array()->required()->shape([
                    'num' => $v->number()->required("subnum"),
                ], 'test sub')
            ], $message),
        ], $message);

        $expected = [
            '_' => $message,
            'age.positive' => "age {$message}",
            'name.required' => "name {$message}",
            'surname.required' => "surname {$message}",
            'passport._' => $message,
            'passport.series.required' => "series {$message}",
            'passport.number.valid' => "is_number",
            'passport.sub._' => 'test sub',
            'passport.sub.num.required' => 'subnum',
        ];
        $data = [
            'age' => -1,
            'passport' => [
                'number' => '123',
                'sub' => [],
            ],
        ];

        $this->assertEquals($expected, $schema->validate($data)->getErrors());
    }

    public function testRepeatedRulesAreAllApplied(): void
    {
        $v = new Validator();

        $schema = $v->string()->contains('a', 'no a')->contains('b');
        $this->assertTrue($schema->isValid('ab'));
        $this->assertFalse($schema->isValid('a'));
        $this->assertFalse($schema->isValid('b'));
        $this->assertEquals(['contains' => 'no a'], $schema->validate('x')->getErrors());

        $v->addValidator('string', 'has', fn($value, $text) => str_contains($value, $text));
        $this->assertFalse($v->string()->test('has', 'a')->test('has', 'b')->isValid('b'));
    }

    public function testRepeatedShapesAreAllApplied(): void
    {
        $v = new Validator();
        $schema = $v->array()
            ->shape(['a' => $v->number()->required('need a')], 'first')
            ->shape(['b' => $v->number()->required('need b')]);

        $this->assertTrue($schema->isValid(['a' => 1, 'b' => 1]));
        $this->assertFalse($schema->isValid(['b' => 1]));
        $this->assertEquals(
            ['_' => 'first', 'a.required' => 'need a', 'b.required' => 'need b'],
            $schema->validate([])->getErrors()
        );
    }

    public function testCustomRuleDoesNotReplaceTypeCheck(): void
    {
        $v = new Validator();
        $v->addValidator('string', 'valid', fn($value) => true);

        $schema = $v->string()->test('valid');
        $this->assertTrue($schema->isValid('x'));
        $this->assertFalse($schema->isValid(123));
    }

    public function testSizeofNull(): void
    {
        $v = new Validator();

        $this->assertTrue($v->array()->sizeof(1)->isValid(null));

        $schema = $v->array()->required('need array')->sizeof(1, 'too small');
        $this->assertFalse($schema->isValid(null));
        $this->assertEquals(['required' => 'need array'], $schema->getErrors());
    }

    public function testShapeMissingOptionalKeyHasNoErrors(): void
    {
        $v = new Validator();
        $schema = $v->array()->shape(['age' => $v->number()], 'bad shape');

        $this->assertTrue($schema->isValid([]));
        $this->assertEquals([], $schema->getErrors());
    }

    public function testNameIsInsertedLiterally(): void
    {
        $v = new Validator();
        $schema = $v->string('cost $0 \\0')->required('[{{name}}]');

        $this->assertEquals(['required' => '[cost $0 \\0]'], $schema->validate(null)->getErrors());
    }

    public function testNumberAcceptsIntegersOnly(): void
    {
        $v = new Validator();

        $this->assertFalse($v->number()->isValid(1.5));
        $this->assertFalse($v->number()->isValid('1'));
    }

    public function testContainsNull(): void
    {
        $v = new Validator();

        $this->assertFalse($v->string()->contains('x')->isValid(null));
    }
}
