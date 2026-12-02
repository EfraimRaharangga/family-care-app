/**
 * Purpose: FC Member & Servant Login Page (Whitelisted Email & Password Authentication).
 * Domain Context: Primary authentication gate for Family Care — History Maker,
 *                 styled with the Calm Editorial Neutral design system and zero emojis.
 * Key Dependencies: @inertiajs/react, @/layouts/auth-layout
 */
import { Head, Link, useForm } from '@inertiajs/react';
import { LoaderCircle, MessageSquareHeart } from 'lucide-react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AuthLayout from '@/layouts/auth-layout';

type LoginForm = {
    email: string;
    password: string;
    remember: boolean;
};

interface LoginProps {
    status?: string;
}

export default function Login({ status }: LoginProps) {
    const { data, setData, post, processing, errors, reset } = useForm<Required<LoginForm>>({
        email: '',
        password: '',
        remember: false,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <AuthLayout
            title="Family Care — History Maker"
            description="Masuk menggunakan akun email yang telah terdaftar dalam whitelist komsel"
        >
            <Head title="Masuk — Family Care" />

            {/* Quick Link for Cell Members to submit anonymous feedback without logging in */}
            <div className="mb-4 rounded-lg border border-[#E2E8F0] bg-[#F8FAFC] p-3">
                <div className="flex items-center justify-between gap-3">
                    <div>
                        <p className="font-mono text-[11px] font-semibold text-[#1E293B] uppercase">
                            Ingin Kirim Feedback Sesi?
                        </p>
                        <p className="text-xs text-[#64748B]">
                            Gunakan 4-digit PIN acara untuk masukan 100% anonim tanpa login.
                        </p>
                    </div>
                    <Link href="/feedback">
                        <Button type="button" variant="outline" size="sm">
                            <MessageSquareHeart className="h-3.5 w-3.5 text-[#4F46E5]" />
                            <span>Isi Feedback</span>
                        </Button>
                    </Link>
                </div>
            </div>

            <form className="flex flex-col gap-5" onSubmit={submit}>
                <div className="grid gap-5">
                    <div className="grid gap-2">
                        <Label htmlFor="email">Alamat Email</Label>
                        <Input
                            id="email"
                            type="email"
                            required
                            autoFocus
                            tabIndex={1}
                            autoComplete="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            placeholder="nama@domain.com"
                        />
                        <InputError message={errors.email} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="password">Password</Label>
                        <Input
                            id="password"
                            type="password"
                            required
                            tabIndex={2}
                            autoComplete="current-password"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            placeholder="Masukkan password Anda"
                        />
                        <InputError message={errors.password} />
                    </div>

                    <div className="flex items-center space-x-3">
                        <Checkbox
                            id="remember"
                            name="remember"
                            checked={data.remember}
                            onClick={() => setData('remember', !data.remember)}
                            tabIndex={3}
                        />
                        <Label htmlFor="remember">Ingat saya di perangkat ini</Label>
                    </div>

                    <Button type="submit" className="mt-2 w-full" tabIndex={4} disabled={processing}>
                        {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                        Masuk ke Aplikasi
                    </Button>
                </div>
            </form>

            {status && <div className="mt-4 text-center text-sm font-medium text-[#047857]">{status}</div>}
        </AuthLayout>
    );
}
