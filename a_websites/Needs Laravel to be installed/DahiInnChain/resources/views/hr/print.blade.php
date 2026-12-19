{{-- Dahiinn P8.S7 ID-0006 LOCKED R1 --}}
{{-- Dahiinn P8.S7 ID-0008 LOCKED R2 --}}
@include('partials.docprint', ['docTitle' => $subject, 'header' => $header, 'subject' => $subject, 'body' => $body, 'ref' => $ref ?? '', 'cancelled' => $cancelled ?? false])
