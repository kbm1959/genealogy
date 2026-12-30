<?php

declare(strict_types=1);

namespace KBM\Genealogy\Editing;

use KBM\Genealogy\Domain\Address;
use KBM\Genealogy\Service\EventTypeService;

/**
 * Prepares the address of a submitted form before it is checked by {@see EditableFields::process()}
 */
final class AddressInput
{
    /** Check box of the form: the old address becomes an event */
    public const KEEP = 'keep_address';

    public function __construct(
        private readonly RelatedRecords $relatedRecords,
        private readonly EventTypeService $eventTypeService
    ) {
    }

    /**
     * Moves the zip code to its own field if the editor wrote it before a known place: "66121 Saarbrücken"
     *
     * @param array<mixed> $input Texts of the form
     * @return array<mixed>
     */
    public function separateZip(array $input, int $folder): array
    {
        $text = is_string($input['city'] ?? null) ? trim((string)preg_replace('/\s+/u', ' ', EditableFields::cleanText($input['city']))) : '';
        if (
            preg_match('/^(\d{4,5}) (.+)$/u', $text, $matches) === 1
            && trim((string)($input['address_zip'] ?? '')) === ''
            && !isset($this->relatedRecords->findDescriptions($input)['location'][$text])
            && !$this->isKnownPlace($folder, $text) && $this->isKnownPlace($folder, $matches[2])
        ) {
            $input['address_zip'] = $matches[1];
            $input['city'] = $matches[2];
        }

        return $input;
    }

    /**
     * Removes the coordinates of the old address, and fills in a new event if the editor wants to keep it. So the event is part of the
     * proposal like any other event.
     *
     * @param array<mixed> $input References already converted with {@see RelatedRecords::parseInput()}
     * @param array<string, string> $current
     * @return array{input:array<mixed>, error:string}
     */
    public function replaceOldAddress(array $input, array $current, int $folder): array
    {
        $old = $new = [];
        foreach ([...Address::FIELDS, 'address_in_use'] as $field) {
            $old[$field] = $current[$field] ?? '';
            $new[$field] = is_string($input[$field] ?? null) ? EditableFields::cleanText($input[$field]) : $old[$field];
        }
        foreach (array_keys(Address::COORDINATES) as $field) {
            $new[$field] = Address::normalizeCoordinate($new[$field]);
        }
        if (Address::hasOldCoordinates($old, $new)) {
            $input = [...$input, ...array_fill_keys(array_keys(Address::COORDINATES), '')];
        }
        if (($input[self::KEEP] ?? '') !== '1' || !$this->canKeepAddress($folder) || !Address::isLeft($old, $new)) {
            return ['input' => $input, 'error' => ''];
        }

        $event = [
            EditableFields::EVENT_TYPE => Address::RESIDENCE,
            'event_text' => Address::buildEventText($old['address'], $old['address_zip']),
            'event_location' => $old['city'],
        ];
        $freeRow = null;
        for ($number = EditableFields::MAX_NEW_ROWS; $number >= 1; $number--) {
            $row = EditableFields::EVENT . '_new' . $number . '_';
            $values = array_map(static fn (string $name): string => trim((string)($input[$row . $name] ?? '')), array_combine(array_keys($event), array_keys($event)));
            if ($values === $event) {
                // The form was sent before.
                return ['input' => $input, 'error' => ''];
            }
            if ($values[EditableFields::EVENT_TYPE] === '') {
                $freeRow = $row;
            }
        }
        if (!$this->hasEvent([...$current, ...$input], $event)) {
            if ($freeRow === null) {
                return ['input' => $input, 'error' => 'eventLimit'];
            }
            foreach ($event as $name => $value) {
                $input[$freeRow . $name] = $value;
            }
        }
        if (!Address::isDifferent($old, $new)) {
            // The new address is not known, and the old one is an event now.
            $input = [...$input, ...array_fill_keys(Address::FIELDS, '')];
        }

        return ['input' => $input, 'error' => ''];
    }

    public function canKeepAddress(int $folder): bool
    {
        $type = $this->eventTypeService->getTypes($folder, EventTypeService::PERSON)[Address::RESIDENCE] ?? null;

        return $type !== null && !$type['isDisabled'];
    }

    /**
     * Returns whether the person already has this event and it is not about to be deleted.
     *
     * @param array<mixed> $values
     * @param array<string, string> $event
     */
    private function hasEvent(array $values, array $event): bool
    {
        foreach (array_keys($values) as $field) {
            if (preg_match('/^(' . EditableFields::EVENT . '_\d+_)' . EditableFields::EVENT_TYPE . '$/', (string)$field, $matches) !== 1) {
                continue;
            }
            $isSame = ($values[$matches[1] . EditableFields::ROW_DELETE] ?? '') !== '1';
            foreach ($event as $name => $value) {
                $isSame = $isSame && trim((string)($values[$matches[1] . $name] ?? '')) === $value;
            }
            if ($isSame) {
                return true;
            }
        }

        return false;
    }

    private function isKnownPlace(int $folder, string $text): bool
    {
        return RelatedRecords::getUid($this->relatedRecords->parseText('location', $folder, $text)) > 0;
    }
}
