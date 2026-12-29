<?php

namespace local\newsletterplugin\models;

/**
 * Which subscribers to read. Every part that is set leaves fewer of them,
 * and without any part it means all subscribers.
 */
class SubscriberFilter
{
    public function __construct(
        /** One of the statuses in Subscriber. */
        public ?string $status = null,
        public ?int $listId = null,
        public ?Segment $segment = null,
        /** The first letters of the email. */
        public ?string $emailStart = null,
    ) {
    }
}
