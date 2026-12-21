<script setup lang="ts">
import { Form, Head } from '@inertiajs/vue3';
import InputError from '@/components/InputError.vue';
import PasswordInput from '@/components/PasswordInput.vue';
import TextLink from '@/components/TextLink.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';
import { store } from '@/routes/register';

defineProps<{
    passwordRules: string;
}>();

defineOptions({
    layout: {
        title: 'طلب اشتراك عيادة',
        description:
            'سجّل عيادتك وحساب مديرها. يبدأ الدخول بعد تفعيل الاشتراك من إدارة المنصة.',
    },
});
</script>

<template>
    <Head title="طلب اشتراك عيادة" />

    <Form
        v-bind="store.form()"
        :reset-on-success="['password', 'password_confirmation']"
        v-slot="{ errors, processing }"
        class="flex flex-col gap-6"
    >
        <div class="grid gap-5">
            <div class="grid gap-2">
                <Label for="clinic_name">اسم العيادة أو المركز</Label>
                <Input
                    id="clinic_name"
                    type="text"
                    required
                    v-focus
                    name="clinic_name"
                    placeholder="مثال: عيادة د. أحمد للأطفال"
                    class="h-11"
                />
                <InputError :message="errors.clinic_name" />
            </div>

            <div class="grid gap-2">
                <Label for="name">اسم مدير العيادة</Label>
                <Input
                    id="name"
                    type="text"
                    required
                    autocomplete="name"
                    name="name"
                    placeholder="الاسم بالكامل"
                    class="h-11"
                />
                <InputError :message="errors.name" />
            </div>

            <div class="grid grid-cols-2 gap-3">
                <div class="grid gap-2">
                    <Label for="specialty"
                        >التخصص
                        <span class="font-normal text-muted-foreground"
                            >(لو المدير طبيب)</span
                        ></Label
                    >
                    <Input
                        id="specialty"
                        type="text"
                        name="specialty"
                        placeholder="باطنة"
                        class="h-11"
                    />
                    <InputError :message="errors.specialty" />
                </div>
                <div class="grid gap-2">
                    <Label for="phone">الهاتف</Label>
                    <Input
                        id="phone"
                        type="tel"
                        inputmode="tel"
                        name="phone"
                        placeholder="01xxxxxxxxx"
                        dir="ltr"
                        class="h-11 text-start"
                    />
                    <InputError :message="errors.phone" />
                </div>
            </div>

            <div class="grid gap-2">
                <Label for="email">البريد الإلكتروني</Label>
                <Input
                    id="email"
                    type="email"
                    required
                    autocomplete="email"
                    name="email"
                    placeholder="name@clinic.com"
                    dir="ltr"
                    class="h-11 text-start"
                />
                <InputError :message="errors.email" />
            </div>

            <div class="grid gap-2">
                <Label for="password">كلمة المرور</Label>
                <PasswordInput
                    id="password"
                    required
                    autocomplete="new-password"
                    name="password"
                    placeholder="••••••••"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password" />
            </div>

            <div class="grid gap-2">
                <Label for="password_confirmation">تأكيد كلمة المرور</Label>
                <PasswordInput
                    id="password_confirmation"
                    required
                    autocomplete="new-password"
                    name="password_confirmation"
                    placeholder="••••••••"
                    :passwordrules="passwordRules"
                />
                <InputError :message="errors.password_confirmation" />
            </div>

            <Button
                type="submit"
                class="mt-2 h-12 w-full"
                :disabled="processing"
                data-test="register-user-button"
            >
                <Spinner v-if="processing" />
                إرسال طلب الاشتراك
            </Button>
        </div>

        <div class="text-center text-sm text-muted-foreground">
            لديك حساب بالفعل؟
            <TextLink :href="login()" class="underline underline-offset-4"
                >تسجيل الدخول</TextLink
            >
        </div>
    </Form>
</template>
