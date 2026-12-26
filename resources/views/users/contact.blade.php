<x-app-layout>
    <div class="relative bg-sky-700 text-white h-64 flex items-center justify-center bg-cover bg-center"
        style="background-image: url('{{ asset('assets/images/page-banner.jpg') }}');">
        <div class="absolute inset-0 bg-black bg-opacity-40"></div>
        <div class="relative z-10 text-center">
            <h2 class="text-4xl font-bold mb-2">Contact Us</h2>
            <ul class="flex justify-center space-x-2 text-sm">
                <li><a href="{{ route('home.index') }}" class="hover:text-primary">Home</a></li>
                <li>/</li>
                <li class="text-primary">Contact Us</li>
            </ul>
        </div>
    </div>

    <section class="py-16">
        <div class="container mx-auto px-4">
            <div class="flex flex-col lg:flex-row gap-8 items-stretch">

                <div class="w-full lg:w-1/3 flex flex-col">
                    <div class="bg-gray-50 p-8 rounded border flex-grow">
                        <h2 class="text-2xl font-bold mb-4">Contact Info</h2>
                        <p class="text-gray-500 mb-6">Send us a message using the form and our team will review it.</p>

                        <div class="space-y-6">
                            <div class="flex items-start space-x-4">
                                <div
                                    class="w-12 h-12 flex-shrink-0 flex items-center justify-center bg-white rounded-full shadow text-primary text-xl">
                                    <i class="fa-solid fa-phone"></i>
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-800">Phone</h4>
                                    <p class="text-sm text-gray-500">{{ config('shop.contact.phone') }}</p>
                                </div>
                            </div>

                            <div class="flex items-start space-x-4">
                                <div
                                    class="w-12 h-12 flex-shrink-0 flex items-center justify-center bg-white rounded-full shadow text-primary text-xl">
                                    <i class="fa-solid fa-envelope"></i>
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-800">Email</h4>
                                    <p class="text-sm text-gray-500">{{ config('shop.contact.email') }}</p>
                                </div>
                            </div>

                            <div class="flex items-start space-x-4">
                                <div
                                    class="w-12 h-12 flex-shrink-0 flex items-center justify-center bg-white rounded-full shadow text-primary text-xl">
                                    <i class="fa-solid fa-location-dot"></i>
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-800">Address</h4>
                                    <p class="text-sm text-gray-500">{{ config('shop.contact.address') }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="flex space-x-4 mt-8" aria-hidden="true">
                            <span class="w-10 h-10 flex items-center justify-center border rounded"><i
                                    class="fa-brands fa-twitter"></i></span>
                            <span class="w-10 h-10 flex items-center justify-center border rounded"><i
                                    class="fa-brands fa-facebook-f"></i></span>
                            <span class="w-10 h-10 flex items-center justify-center border rounded"><i
                                    class="fa-brands fa-instagram"></i></span>
                        </div>
                    </div>

                    <div class="hidden lg:block mt-6">
                        <img src="{{ asset('assets/images/contact-info.png') }}" alt="Contact"
                            class="w-full rounded shadow-sm" />
                    </div>
                </div>

                <div class="w-full lg:w-2/3">
                    <div class="bg-gray-50 p-8 rounded border h-full">
                        <h2 class="text-2xl font-bold mb-6">Get In Touch</h2>
                        @if (session('success'))
                            <div class="mb-6 p-4 bg-green-100 text-green-700 rounded" role="status">
                                {{ session('success') }}</div>
                        @endif
                        <form id="contact-form" method="POST" action="{{ route('contact.store') }}" class="space-y-6">
                            @csrf
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label for="contact-name" class="sr-only">Name</label>
                                    <input id="contact-name" type="text" name="name"
                                        value="{{ old('name', auth()->user()?->name) }}" placeholder="Name*"
                                        maxlength="255"
                                        class="w-full border p-3 rounded focus:outline-none focus:border-primary bg-white"
                                        required />
                                    @error('name')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="contact-email" class="sr-only">Email</label>
                                    <input id="contact-email" type="email" name="email"
                                        value="{{ old('email', auth()->user()?->email) }}" placeholder="Email*"
                                        maxlength="255"
                                        class="w-full border p-3 rounded focus:outline-none focus:border-primary bg-white"
                                        required />
                                    @error('email')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <label for="contact-subject" class="sr-only">Subject</label>
                                    <input id="contact-subject" type="text" name="subject"
                                        value="{{ old('subject') }}" placeholder="Subject" maxlength="255"
                                        class="w-full border p-3 rounded focus:outline-none focus:border-primary bg-white" />
                                    @error('subject')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                                <div>
                                    <label for="contact-phone" class="sr-only">Phone number</label>
                                    <input id="contact-phone" type="text" name="phone"
                                        value="{{ old('phone', auth()->user()?->mobile) }}" placeholder="Phone No"
                                        maxlength="30"
                                        class="w-full border p-3 rounded focus:outline-none focus:border-primary bg-white" />
                                    @error('phone')
                                        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                    @enderror
                                </div>
                            </div>
                            <div>
                                <label for="contact-message" class="sr-only">Message</label>
                                <textarea id="contact-message" name="message" placeholder="Write your message here..." maxlength="5000"
                                    class="w-full border p-3 rounded h-48 focus:outline-none focus:border-primary bg-white" required>{{ old('message') }}</textarea>
                                @error('message')
                                    <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
                                @enderror
                            </div>

                            <button type="submit"
                                class="bg-sky-800 text-white px-8 py-3 rounded hover:bg-primary transition shadow-lg font-medium">Send
                                Message</button>
                        </form>
                    </div>
                </div>

            </div>
        </div>
    </section>

</x-app-layout>
