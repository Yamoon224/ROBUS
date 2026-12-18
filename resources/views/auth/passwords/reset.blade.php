@extends('layouts.app')

@section('title', 'Renitialisation du mot de passe')
<style>
    body {
        background-color: #282828 !important;
    }
</style>
@section('content')
    <div class="grid grid-cols-12 gap-6 mt-20">
        <div class="intro-y col-span-12 lg:col-span-4">
            <!-- BEGIN: Form Validation -->
            <div class="intro-y box">

            </div>
            <!-- END: Form Validation -->
        </div>
        <div class="intro-y col-span-12 lg:col-span-4 my-2">
            <!-- BEGIN: Input -->
            <div class="intro-y box">
                <div
                    class="flex flex-col sm:flex-row items-center p-5 border-b border-slate-200/60 dark:border-darkmode-400">
                    <h2 class="font-medium text-base mr-auto">
                        Votre adresse email pour la renitialisation
                    </h2>
                </div>
                <div id="input" class="p-5">
                    <div class="preview">
                        <form method="POST" action="{{ route('reset.admin.password') }}">
                            @csrf
                            <input type="hidden" name="token" value="{{ $token }}">
                            @if (Session::has('message'))
                                <p class="alert {{ Session::get('alert-class', 'alert-info') }}">
                                    {{ Session::get('message') }}</p>
                            @endif
                            <div class="mb-1">
                                <label for="email" class="form-label">Adresse email <span
                                        class="text-danger">*</span></label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror"
                                    name="email" value="{{ old('email') }}" aria-describedby="email" tabindex="1"
                                    autofocus />
                                @error('email')
                                    <span class="invalid-feedback" role="alert">
                                        <strong>{{ $message }}</strong>
                                    </span>
                                @enderror
                            </div>

                            <div class="mb-1 mt-6" x-data="{ show: true }">
                                <label for="password" class="form-label">Mot de passe <span
                                        class="text-danger">*</span></label>
                                <div class="input-group input-group-merge form-password-toggle">
                                    <input placeholder="" :type="show ? 'password' : 'text'" id="password" tabindex="2"
                                        aria-describedby="password" name="password" required autocomplete="current-password"
                                        class="form-control
                                    focus:placeholder-gray-500
                                    focus:bg-white 
                                    focus:border-gray-600  
                                 focus:outline-none @error('password') is-invalid @enderror">
                                    <div class="input-group-text cursor-pointer">
                                        <svg class="h-4 text-gray-700" fill="none" @click="show = !show"
                                            :class="{ 'hidden': !show, 'block': show }" xmlns="http://www.w3.org/2000/svg"
                                            viewbox="0 0 576 512">
                                            <path fill="currentColor"
                                                d="M572.52 241.4C518.29 135.59 410.93 64 288 64S57.68 135.64 3.48 241.41a32.35 32.35 0 0 0 0 29.19C57.71 376.41 165.07 448 288 448s230.32-71.64 284.52-177.41a32.35 32.35 0 0 0 0-29.19zM288 400a144 144 0 1 1 144-144 143.93 143.93 0 0 1-144 144zm0-240a95.31 95.31 0 0 0-25.31 3.79 47.85 47.85 0 0 1-66.9 66.9A95.78 95.78 0 1 0 288 160z">
                                            </path>
                                        </svg>

                                        <svg class="h-4 text-gray-700" fill="none" @click="show = !show"
                                            :class="{ 'block': !show, 'hidden': show }" xmlns="http://www.w3.org/2000/svg"
                                            viewbox="0 0 640 512">
                                            <path fill="currentColor"
                                                d="M320 400c-75.85 0-137.25-58.71-142.9-133.11L72.2 185.82c-13.79 17.3-26.48 35.59-36.72 55.59a32.35 32.35 0 0 0 0 29.19C89.71 376.41 197.07 448 320 448c26.91 0 52.87-4 77.89-10.46L346 397.39a144.13 144.13 0 0 1-26 2.61zm313.82 58.1l-110.55-85.44a331.25 331.25 0 0 0 81.25-102.07 32.35 32.35 0 0 0 0-29.19C550.29 135.59 442.93 64 320 64a308.15 308.15 0 0 0-147.32 37.7L45.46 3.37A16 16 0 0 0 23 6.18L3.37 31.45A16 16 0 0 0 6.18 53.9l588.36 454.73a16 16 0 0 0 22.46-2.81l19.64-25.27a16 16 0 0 0-2.82-22.45zm-183.72-142l-39.3-30.38A94.75 94.75 0 0 0 416 256a94.76 94.76 0 0 0-121.31-92.21A47.65 47.65 0 0 1 304 192a46.64 46.64 0 0 1-1.54 10l-73.61-56.89A142.31 142.31 0 0 1 320 112a143.92 143.92 0 0 1 144 144c0 21.63-5.29 41.79-13.9 60.11z">
                                            </path>
                                        </svg>

                                    </div>
                                    @error('password')
                                        <span class="invalid-feedback" role="alert">
                                            <strong>{{ $message }}</strong>
                                        </span>
                                    @enderror
                                </div>
                            </div>
                            <div class="intro-y col-span-12 sm:col-span-12 mt-6">
                                <label class="form-label">Confirmer Mot de passe <span class="text-danger">*</span></label>
                                <input type="password" class="form-control @error('password') is-invalid @enderror"
                                    name="password_confirmation" id="password_confirmation" required>
                            </div>
                            <div class="text-center">
                                <button type="submit"
                                    class="btn btn-primary btn-block enter-btn mt-4 mb-4">Renitialiser</button>
                            </div>
                           
                        </form>
                    </div>
                </div>
            </div>
            <!-- END: Input -->

        </div>

        <div class="intro-y col-span-12 lg:col-span-4">
            <!-- BEGIN: Form Validation -->
            <div class="intro-y box">

            </div>
            <!-- END: Form Validation -->
        </div>

    </div>
@endsection
