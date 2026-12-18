<script setup lang="ts">
import GuardianActionError from '../two-factor/GuardianActionError.vue'
import GuardianState from '../two-factor/GuardianState.vue'
import { formatDate, guardianData, useGuardianAction, useGuardianLoad, type GuardianPage } from '../two-factor/guardian'
import type { GuardianApproval } from './security'

/**
 * The approvals section of `/guardian/security`: the actions waiting for
 * the current user's approval (`guardian.me.approvals.index`, `pending`),
 * each with what it does (title and summary), where its code went (masked)
 * and when it expires. The user approves one with the code they received
 * (`guardian.approvals.approve`), and the action runs when whoever asked
 * retries; or refuses it (`guardian.approvals.deny`) after a confirmation.
 * Approving by passkey happens where the action was asked for.
 */
const { t } = useI18n()
const approving = useGuardianAction()
const denying = useGuardianAction()

const codes = reactive<Record<string, string>>({})
const attempted = ref<string | null>(null)

const { client, data: approvals, pending, failed, status, reload } = useGuardianLoad(async guardian =>
  guardianData<GuardianPage<GuardianApproval>>(await guardian.GET('/me/approvals', { params: { query: { status: 'pending' } } })).data)

function summaryOf(approval: GuardianApproval): [string, string][] {
  return Object.entries(approval.summary as Record<string, string>)
}

async function approve(approval: GuardianApproval): Promise<void> {
  const code = (codes[approval.id] ?? '').trim()

  if (!client || code === '') {
    return
  }

  attempted.value = approval.id

  if (await approving.run(async () => guardianData(await client.POST('/approvals/{approval}/approve', { params: { path: { approval: approval.id } }, body: { code } })))) {
    codes[approval.id] = ''
    await reload()
  }
}

async function deny(approval: GuardianApproval): Promise<void> {
  if (!client || !window.confirm(t('guardian.security.approvals.confirm_deny', { title: approval.title }))) {
    return
  }

  if (await denying.run(async () => guardianData(await client.POST('/approvals/{approval}/deny', { params: { path: { approval: approval.id } } })))) {
    await reload()
  }
}
</script>

<template>
  <UCard data-testid="guardian-security-approvals">
    <template #header>
      <h2 class="font-semibold">{{ t('guardian.security.approvals.title') }}</h2>
    </template>
    <GuardianState :ready="!pending && approvals !== null" :failed="failed" :status="status" compact>
      <div class="space-y-4">
        <GuardianActionError :action="approving" />
        <GuardianActionError :action="denying" />
        <p v-if="(approvals ?? []).length === 0" class="text-sm text-muted" data-testid="guardian-approvals-none">{{ t('guardian.security.approvals.none') }}</p>
        <ul v-else class="divide-y divide-default text-sm">
          <li v-for="approval in approvals ?? []" :key="approval.id" class="space-y-2 py-3" :data-testid="`guardian-approval-${approval.id}`">
            <p class="font-medium">{{ approval.title }}</p>
            <dl class="grid grid-cols-[auto_1fr] gap-x-3 text-muted">
              <template v-for="[label, value] in summaryOf(approval)" :key="label">
                <dt>{{ label }}</dt>
                <dd>{{ value }}</dd>
              </template>
            </dl>
            <p class="text-xs text-muted">
              {{ approval.destination ? t('guardian.security.approvals.sent_to', { destination: approval.destination }) : t('guardian.security.approvals.by_method', { method: approval.method ?? '' }) }}
              · {{ t('guardian.security.approvals.expires', { date: formatDate(approval.expires_at) }) }}
            </p>
            <form class="flex flex-wrap items-center gap-2" :data-testid="`guardian-approval-form-${approval.id}`" @submit.prevent="approve(approval)">
              <UInput v-model="codes[approval.id]" inputmode="numeric" autocomplete="one-time-code" :placeholder="t('guardian.security.approvals.code')" class="w-36" :data-testid="`guardian-approval-code-${approval.id}`" />
              <UButton type="submit" size="sm" icon="i-lucide-check" :loading="approving.busy.value" :data-testid="`guardian-approval-approve-${approval.id}`">{{ t('guardian.security.approvals.approve') }}</UButton>
              <UButton size="sm" color="error" variant="ghost" icon="i-lucide-x" :data-testid="`guardian-approval-deny-${approval.id}`" @click="deny(approval)">{{ t('guardian.security.approvals.deny') }}</UButton>
            </form>
            <p v-if="approving.errors.value.code?.[0] && attempted === approval.id" class="text-sm text-error" :data-testid="`guardian-approval-error-${approval.id}`">{{ approving.errors.value.code[0] }}</p>
          </li>
        </ul>
      </div>
    </GuardianState>
  </UCard>
</template>
