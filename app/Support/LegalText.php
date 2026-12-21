<?php

namespace App\Support;

/**
 * Starting text for the Rental Terms and Privacy Policy pages.
 * The client edits both in Admin → Website settings → Legal; these defaults are only used
 * until then. They are a plain-language starting point, not legal advice: have them reviewed.
 */
class LegalText
{
    public static function terms(): string
    {
        return <<<'HTML'
<h2>1. Booking</h2>
<p>A booking made on this website is a <strong>request</strong>. It becomes binding only when our office confirms it by phone, SMS or e-mail. Prices shown are estimates based on the selected dates and options; the confirmed price is the one stated in our confirmation.</p>

<h2>2. Driver requirements</h2>
<ul>
<li>The renter must present a valid national ID or passport.</li>
<li>Anyone driving the vehicle must hold a valid driving licence for that vehicle class.</li>
<li>Only drivers named at pick-up may drive the vehicle, unless the rental includes our driver.</li>
</ul>

<h2>3. Payment and deposit</h2>
<p>The rental price is payable at or before pick-up. A refundable security deposit may be required; it is returned after the vehicle is returned in the agreed condition, less any amounts owed under these terms.</p>

<h2>4. Rental period</h2>
<p>Rental days are counted from the pick-up date to the return date. Late returns may be charged as an additional day. Please contact us in advance if you need to extend; extensions depend on availability.</p>

<h2>5. Use of the vehicle</h2>
<ul>
<li>The vehicle must be used lawfully and with reasonable care, and must not be sub-rented.</li>
<li>Traffic fines and penalties incurred during the rental are the renter's responsibility.</li>
<li>Fuel: the vehicle should be returned with the same fuel level as at pick-up.</li>
<li>Travel outside Addis Ababa must be agreed with us before pick-up.</li>
</ul>

<h2>6. Damage, accidents and breakdown</h2>
<p>Report any accident, damage or breakdown to us immediately. The renter is responsible for damage caused by misuse or negligence, as assessed at return. Do not authorise repairs without our approval.</p>

<h2>7. Cancellation</h2>
<p>You may cancel a booking free of charge before it is handed over by calling or messaging our office. We may cancel a booking if the vehicle becomes unavailable; in that case we will offer an alternative where possible.</p>

<h2>8. Contact</h2>
<p>Questions about these terms: please call us or use the contact form on this website.</p>
HTML;
    }

    public static function privacy(): string
    {
        return <<<'HTML'
<h2>What we collect</h2>
<p>When you book a vehicle or contact us we collect the details you give us: your name, phone number, e-mail address (optional), the dates and vehicle you are interested in, and your message. We also record the IP address of the request to protect the website against abuse.</p>

<p>If you create an account we also keep your name, e-mail, phone number and a scrambled (hashed) form of your password, and link your bookings to it. You can delete the account at any time under My details; booking records are kept as described below.</p>

<h2>How we use it</h2>
<ul>
<li>To process and confirm your booking and contact you about it by phone, SMS or e-mail.</li>
<li>To answer your enquiry.</li>
<li>To keep records required for our business and by law.</li>
</ul>
<p>We do not sell your personal data or use it for advertising.</p>

<h2>Who can see it</h2>
<p>Only authorised Bittech staff. Service providers that help us run the website, e-mail and SMS process data on our behalf and only for these purposes.</p>

<h2>How long we keep it</h2>
<p>Booking records are kept as long as needed for our business and legal obligations. Contact messages are deleted when no longer needed.</p>

<h2>Security</h2>
<p>The website uses an encrypted (HTTPS) connection and access to customer data is restricted to staff accounts.</p>

<h2>Your rights</h2>
<p>You may ask to see, correct or delete the personal data we hold about you by contacting our office.</p>

<h2>Cookies</h2>
<p>This website only uses the cookies needed for it to work (for example, to protect forms). It does not use advertising cookies.</p>
HTML;
    }
}
