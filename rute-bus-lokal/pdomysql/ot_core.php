<?php
declare(strict_types=1);

function otCharLength(string $text): int
{
    return mb_strlen($text, 'UTF-8');
}

function otInputLength(array $operation): int
{
    $length = 0;
    foreach ($operation as $component) {
        if (isset($component['retain'])) {
            $length += $component['retain'];
        } elseif (isset($component['delete'])) {
            $length += $component['delete'];
        }
    }
    return $length;
}

function otValidateOperation(mixed $raw, int $expectedLength): array
{
    if (!is_array($raw) || !array_is_list($raw) || count($raw) > 2000) {
        throw new InvalidArgumentException('Format operasi OT tidak valid.');
    }

    $operation = [];
    foreach ($raw as $component) {
        if (!is_array($component) || count($component) !== 1) {
            throw new InvalidArgumentException('Komponen operasi OT tidak valid.');
        }
        $type = array_key_first($component);
        $value = $component[$type];
        if (($type === 'retain' || $type === 'delete')
            && is_int($value) && $value > 0) {
            $operation[] = [$type => $value];
        } elseif ($type === 'insert' && is_string($value) && $value !== '') {
            $operation[] = ['insert' => $value];
        } else {
            throw new InvalidArgumentException('Komponen operasi OT tidak valid.');
        }
    }

    if ($operation === [] || otInputLength($operation) !== $expectedLength) {
        throw new InvalidArgumentException('Operasi OT tidak cocok dengan panjang teks basis.');
    }
    return $operation;
}

function otAppend(array &$operation, string $type, int|string $value): void
{
    if (($type === 'retain' || $type === 'delete') && $value === 0) {
        return;
    }
    $last = count($operation) - 1;
    if ($type === 'insert' && $last >= 0 && isset($operation[$last]['insert'])) {
        $operation[$last]['insert'] .= $value;
    } elseif (($type === 'retain' || $type === 'delete')
        && $last >= 0 && isset($operation[$last][$type])) {
        $operation[$last][$type] += $value;
    } else {
        $operation[] = [$type => $value];
    }
}

function otComponentType(?array $component): ?string
{
    return $component === null ? null : (string)array_key_first($component);
}

function otComponentLength(array $component): int
{
    $type = otComponentType($component);
    return $type === 'insert'
        ? otCharLength($component['insert'])
        : (int)$component[$type];
}

function otTake(array $operation, int &$index, int &$offset, int $length): array
{
    $component = $operation[$index];
    $type = otComponentType($component);
    if ($type === 'insert') {
        $value = mb_substr($component['insert'], $offset, $length, 'UTF-8');
        $piece = ['insert' => $value];
    } else {
        $piece = [$type => $length];
    }

    $offset += $length;
    if ($offset === otComponentLength($component)) {
        $index++;
        $offset = 0;
    }
    return $piece;
}

function otTransformOperation(array $operation, array $against, bool $operationHasPriority): array
{
    $result = [];
    $aIndex = 0;
    $bIndex = 0;
    $aOffset = 0;
    $bOffset = 0;

    while (isset($operation[$aIndex]) || isset($against[$bIndex])) {
        $a = $operation[$aIndex] ?? null;
        $b = $against[$bIndex] ?? null;
        $aType = otComponentType($a);
        $bType = otComponentType($b);

        if ($bType === 'insert' && !($aType === 'insert' && $operationHasPriority)) {
            otAppend($result, 'retain', otComponentLength($b));
            $bIndex++;
            $bOffset = 0;
            continue;
        }
        if ($aType === 'insert') {
            otAppend($result, 'insert', $a['insert']);
            $aIndex++;
            $aOffset = 0;
            continue;
        }
        if ($a === null) {
            if ($bType === 'retain') {
                otAppend($result, 'retain', otComponentLength($b) - $bOffset);
            }
            $bIndex++;
            $bOffset = 0;
            continue;
        }
        if ($b === null) {
            if ($aType === 'retain' || $aType === 'delete') {
                otAppend($result, $aType, otComponentLength($a) - $aOffset);
            }
            $aIndex++;
            $aOffset = 0;
            continue;
        }

        $take = min(
            otComponentLength($a) - $aOffset,
            otComponentLength($b) - $bOffset
        );
        if ($aType === 'retain' && $bType === 'retain') {
            otAppend($result, 'retain', $take);
        } elseif ($aType === 'delete' && $bType === 'retain') {
            otAppend($result, 'delete', $take);
        }

        otTake($operation, $aIndex, $aOffset, $take);
        otTake($against, $bIndex, $bOffset, $take);
    }

    return $result;
}

function otApplyOperation(string $text, array $operation): string
{
    $characters = mb_str_split($text, 1, 'UTF-8');
    $cursor = 0;
    $result = '';
    foreach ($operation as $component) {
        if (isset($component['insert'])) {
            $result .= $component['insert'];
        } elseif (isset($component['retain'])) {
            $result .= implode('', array_slice($characters, $cursor, $component['retain']));
            $cursor += $component['retain'];
        } elseif (isset($component['delete'])) {
            $cursor += $component['delete'];
        }
    }
    if ($cursor !== count($characters)) {
        throw new InvalidArgumentException('Operasi OT tidak mengonsumsi seluruh teks.');
    }
    return $result;
}
