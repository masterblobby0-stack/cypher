<?php
// app/Http/Controllers/LandingController.php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use App\Models\NewsletterSubscriber;
use App\Models\ContactMessage;

class LandingController extends Controller
{
    /**
     * Landing page with SEO meta
     */
    public function index()
    {
        $meta = [
            'title' => 'Radiax Billing - ISP Management & Billing Software for Africa',
            'description' => 'The complete ISP management and billing solution for Internet Service Providers in Africa. Automate billing, manage customers with M-Pesa integration, MikroTik support, and more.',
            'keywords' => 'ISP billing software, internet service provider management, MikroTik billing, M-Pesa ISP, hotspot billing, PPPoE billing, Kenya ISP software, Africa ISP solution, RADIUS billing, WiFi billing',
            'canonical' => 'https://radiaxisp.com',
            'og_image' => asset('images/og-image.png'),
            'og_type' => 'website',
        ];

        return view('landing.index', compact('meta'));
    }

    /**
     * Features page
     */
    public function features()
    {
        $meta = [
            'title' => 'Features - Radiax Billing | Complete ISP Management Tools',
            'description' => 'Explore Radiax Billing features: Automated billing, M-Pesa & Airtel Money integration, MikroTik router management, Hotspot & PPPoE support, SMS notifications, and more.',
            'keywords' => 'ISP billing features, MikroTik integration, M-Pesa billing, hotspot management, PPPoE server, RADIUS authentication, bandwidth management',
            'canonical' => 'https://radiaxisp.com/features',
        ];

        return view('landing.features', compact('meta'));
    }

    /**
     * Pricing page
     */
    public function pricing()
    {
        $meta = [
            'title' => 'Pricing - Radiax Billing | Affordable ISP Billing Plans',
            'description' => 'Simple, transparent pricing for ISP billing software. Start free, pay as you grow. Plans from KES 1,500/month. No hidden fees.',
            'keywords' => 'ISP billing pricing, affordable ISP software, billing software cost, Kenya ISP pricing',
            'canonical' => 'https://radiaxisp.com/pricing',
        ];

        $plans = $this->getPricingPlans();

        return view('landing.pricing', compact('meta', 'plans'));
    }

    /**
     * About page
     */
    public function about()
    {
        $meta = [
            'title' => 'About Us - Radiax Billing | Built for African ISPs',
            'description' => 'Learn about Radiax Billing - the ISP management solution built specifically for Internet Service Providers in Africa. Our mission, team, and story.',
            'keywords' => 'about Radiax, ISP software company, Kenya tech company, African ISP solutions',
            'canonical' => 'https://radiaxisp.com/about',
        ];

        return view('landing.about', compact('meta'));
    }

    /**
     * Contact page
     */
    public function contact()
    {
        $meta = [
            'title' => 'Contact Us - Radiax Billing | Get in Touch',
            'description' => 'Contact Radiax Billing for sales inquiries, support, or partnership opportunities. Phone: +254 796 858 747, Email: info@radiaxisp.com',
            'keywords' => 'contact Radiax, ISP billing support, sales inquiry',
            'canonical' => 'https://radiaxisp.com/contact',
        ];

        return view('landing.contact', compact('meta'));
    }

    /**
     * Blog listing
     */
    public function blog()
    {
        $meta = [
            'title' => 'Blog - Radiax Billing | ISP Industry Insights & Tips',
            'description' => 'Read the latest articles on ISP management, billing best practices, MikroTik tutorials, and industry insights from Radiax Billing.',
            'keywords' => 'ISP blog, MikroTik tutorials, billing tips, internet provider guides',
            'canonical' => 'https://radiaxisp.com/blog',
        ];

        // You can integrate with a blog model later
        $posts = [];

        return view('landing.blog', compact('meta', 'posts'));
    }

    /**
     * Single blog post
     */
    public function blogPost($slug)
    {
        // Integrate with blog model
        abort(404);
    }

    /**
     * Privacy Policy
     */
    public function privacy()
    {
        $meta = [
            'title' => 'Privacy Policy - Radiax Billing',
            'description' => 'Radiax Billing privacy policy. Learn how we collect, use, and protect your data.',
            'canonical' => 'https://radiaxisp.com/privacy-policy',
            'robots' => 'noindex, follow',
        ];

        return view('landing.privacy', compact('meta'));
    }

    /**
     * Terms of Service
     */
    public function terms()
    {
        $meta = [
            'title' => 'Terms of Service - Radiax Billing',
            'description' => 'Radiax Billing terms of service and conditions of use.',
            'canonical' => 'https://radiaxisp.com/terms-of-service',
            'robots' => 'noindex, follow',
        ];

        return view('landing.terms', compact('meta'));
    }

    /**
     * Cookie Policy
     */
    public function cookies()
    {
        $meta = [
            'title' => 'Cookie Policy - Radiax Billing',
            'description' => 'Learn about the cookies used on Radiax Billing website.',
            'canonical' => 'https://radiaxisp.com/cookie-policy',
            'robots' => 'noindex, follow',
        ];

        return view('landing.cookies', compact('meta'));
    }

    /**
     * Submit contact form
     */
    public function submitContact(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'nullable|string|max:20',
            'subject' => 'nullable|string|max:255',
            'message' => 'required|string|max:2000',
            'company' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Please check the form and try again.',
                    'errors' => $validator->errors()
                ], 422);
            }

            return back()
                ->withErrors($validator)
                ->withInput()
                ->with('error', 'Please check the form and try again.');
        }

        try {
            $contact = ContactMessage::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'subject' => $request->subject ?? 'General Inquiry',
                'message' => $request->message,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            // Send notification email
            $this->sendContactNotification($contact);

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Thank you for your message! We\'ll get back to you within 24 hours.'
                ]);
            }

            return back()->with('success', 'Thank you for your message! We\'ll get back to you within 24 hours.');

        } catch (\Exception $e) {
            Log::error('Contact form error: ' . $e->getMessage());

            if ($request->ajax() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Something went wrong. Please email us directly at info@radiaxisp.com'
                ], 500);
            }

            return back()->withInput()->with('error', 'Something went wrong. Please email us directly at info@radiaxisp.com');
        }
    }

    /**
     * Subscribe to newsletter
     */
    public function subscribeNewsletter(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:255',
        ]);

        if ($validator->fails()) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Please enter a valid email.'], 422);
            }
            return back()->with('error', 'Please enter a valid email.');
        }

        try {
            $existing = NewsletterSubscriber::where('email', $request->email)->first();

            if ($existing) {
                if ($existing->is_active) {
                    return $request->ajax()
                        ? response()->json(['success' => false, 'message' => 'Already subscribed!'], 422)
                        : back()->with('info', 'This email is already subscribed.');
                }
                $existing->resubscribe();
            } else {
                NewsletterSubscriber::create([
                    'email' => $request->email,
                    'ip_address' => $request->ip(),
                    'source' => $request->input('source', 'website'),
                    'subscribed_at' => now(),
                ]);
            }

            return $request->ajax()
                ? response()->json(['success' => true, 'message' => 'Thank you for subscribing!'])
                : back()->with('success', 'Thank you for subscribing!');

        } catch (\Exception $e) {
            Log::error('Newsletter error: ' . $e->getMessage());
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => 'Something went wrong.'], 500)
                : back()->with('error', 'Something went wrong.');
        }
    }

    /**
     * Unsubscribe from newsletter
     */
    public function unsubscribeNewsletter(Request $request, $token = null)
    {
        $email = $token ? base64_decode($token) : $request->input('email');

        if (!$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return view('landing.unsubscribe', ['success' => false, 'message' => 'Invalid unsubscribe link.']);
        }

        $subscriber = NewsletterSubscriber::where('email', $email)->first();

        if ($subscriber) {
            $subscriber->unsubscribe();
            return view('landing.unsubscribe', ['success' => true, 'message' => 'You have been unsubscribed successfully.']);
        }

        return view('landing.unsubscribe', ['success' => false, 'message' => 'Email not found.']);
    }

    /**
     * Request demo
     */
    public function requestDemo(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'company' => 'nullable|string|max:255',
            'customers' => 'nullable|string|max:50',
        ]);

        if ($validator->fails()) {
            return $request->ajax()
                ? response()->json(['success' => false, 'errors' => $validator->errors()], 422)
                : back()->withErrors($validator)->withInput();
        }

        try {
            ContactMessage::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'subject' => 'Demo Request',
                'message' => "Company: {$request->company}\nEstimated Customers: {$request->customers}",
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]);

            // Send notification
            $this->sendDemoRequestNotification($request->all());

            return $request->ajax()
                ? response()->json(['success' => true, 'message' => 'Demo request received! We\'ll contact you shortly.'])
                : back()->with('success', 'Demo request received! We\'ll contact you shortly.');

        } catch (\Exception $e) {
            Log::error('Demo request error: ' . $e->getMessage());
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => 'Something went wrong.'], 500)
                : back()->with('error', 'Something went wrong.');
        }
    }

    /**
     * Generate sitemap.xml
     */
    public function sitemap()
    {
        $sitemap = Cache::remember('sitemap', 3600, function () {
            $urls = [
                ['loc' => 'https://radiaxisp.com', 'priority' => '1.0', 'changefreq' => 'weekly'],
                ['loc' => 'https://radiaxisp.com/features', 'priority' => '0.9', 'changefreq' => 'monthly'],
                ['loc' => 'https://radiaxisp.com/pricing', 'priority' => '0.9', 'changefreq' => 'monthly'],
                ['loc' => 'https://radiaxisp.com/about', 'priority' => '0.7', 'changefreq' => 'monthly'],
                ['loc' => 'https://radiaxisp.com/contact', 'priority' => '0.8', 'changefreq' => 'monthly'],
                ['loc' => 'https://radiaxisp.com/blog', 'priority' => '0.8', 'changefreq' => 'weekly'],
            ];

            $xml = '<?xml version="1.0" encoding="UTF-8"?>';
            $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

            foreach ($urls as $url) {
                $xml .= '<url>';
                $xml .= '<loc>' . $url['loc'] . '</loc>';
                $xml .= '<lastmod>' . now()->toDateString() . '</lastmod>';
                $xml .= '<changefreq>' . $url['changefreq'] . '</changefreq>';
                $xml .= '<priority>' . $url['priority'] . '</priority>';
                $xml .= '</url>';
            }

            $xml .= '</urlset>';

            return $xml;
        });

        return response($sitemap, 200)->header('Content-Type', 'application/xml');
    }

    /**
     * Generate robots.txt
     */
    public function robots()
    {
        $robots = "User-agent: *\n";
        $robots .= "Allow: /\n";
        $robots .= "Disallow: /admin/\n";
        $robots .= "Disallow: /api/\n";
        $robots .= "Disallow: /dashboard/\n";
        $robots .= "Disallow: /home/\n";
        $robots .= "\n";
        $robots .= "Sitemap: https://radiaxisp.com/sitemap.xml\n";

        return response($robots, 200)->header('Content-Type', 'text/plain');
    }

    /**
     * Get pricing plans
     */
    protected function getPricingPlans(): array
    {
        return [
            [
                'name' => 'Starter',
                'price' => 1500,
                'currency' => 'KES',
                'period' => 'month',
                'description' => 'Perfect for small ISPs',
                'features' => [
                    'Up to 100 customers',
                    '1 Router/Site',
                    'M-Pesa Integration',
                    'SMS Notifications',
                    'Email Support',
                    'Basic Reports',
                ],
                'popular' => false,
            ],
            [
                'name' => 'Professional',
                'price' => 3500,
                'currency' => 'KES',
                'period' => 'month',
                'description' => 'For growing ISPs',
                'features' => [
                    'Up to 500 customers',
                    '5 Routers/Sites',
                    'M-Pesa + Airtel Money',
                    'SMS + WhatsApp',
                    'Priority Support',
                    'Advanced Reports',
                    'NetPoints Rewards',
                    'Custom Branding',
                ],
                'popular' => true,
            ],
            [
                'name' => 'Enterprise',
                'price' => null,
                'currency' => 'KES',
                'period' => 'month',
                'description' => 'For large operations',
                'features' => [
                    'Unlimited customers',
                    'Unlimited Routers',
                    'All Payment Methods',
                    'White-label Option',
                    'Dedicated Support',
                    'Custom Integrations',
                    'SLA Guarantee',
                    'On-premise Option',
                ],
                'popular' => false,
            ],
        ];
    }

    /**
     * Send contact notification email
     */
    protected function sendContactNotification(ContactMessage $contact): void
    {
        try {
            Mail::raw(
                "New Contact Form Submission\n\n" .
                "Name: {$contact->name}\n" .
                "Email: {$contact->email}\n" .
                "Phone: {$contact->phone}\n" .
                "Subject: {$contact->subject}\n\n" .
                "Message:\n{$contact->message}\n\n" .
                "---\n" .
                "IP: {$contact->ip_address}\n" .
                "Time: " . now()->format('Y-m-d H:i:s'),
                function ($mail) use ($contact) {
                    $mail->to('info@radiaxisp.com')
                        ->subject("[Contact] {$contact->subject}")
                        ->replyTo($contact->email, $contact->name);
                }
            );
        } catch (\Exception $e) {
            Log::warning('Failed to send contact notification: ' . $e->getMessage());
        }
    }

    /**
     * Send demo request notification
     */
    protected function sendDemoRequestNotification(array $data): void
    {
        try {
            Mail::raw(
                "New Demo Request\n\n" .
                "Name: {$data['name']}\n" .
                "Email: {$data['email']}\n" .
                "Phone: {$data['phone']}\n" .
                "Company: " . ($data['company'] ?? 'N/A') . "\n" .
                "Est. Customers: " . ($data['customers'] ?? 'N/A') . "\n\n" .
                "Time: " . now()->format('Y-m-d H:i:s'),
                function ($mail) use ($data) {
                    $mail->to('info@radiaxisp.com')
                        ->subject("[Demo Request] {$data['name']} - {$data['company']}")
                        ->replyTo($data['email'], $data['name']);
                }
            );
        } catch (\Exception $e) {
            Log::warning('Failed to send demo notification: ' . $e->getMessage());
        }
    }
}