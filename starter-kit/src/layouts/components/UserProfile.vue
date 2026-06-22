<script setup lang="ts">
import { PerfectScrollbar } from 'vue3-perfect-scrollbar'
import { avatarText } from '@/@core/utils/formatters'

// Pull real user data from the auth cookie set at login
const userData = useCookie<{ name: string; email: string; role: string; position_title?: string } | null>('userData')

const displayName     = computed(() => userData.value?.name ?? 'User')
const displaySubtitle = computed(() => userData.value?.position_title || userData.value?.role || '')

const userProfileList = [
  { type: 'divider' },
  {
    type: 'navItem',
    icon: 'ri-user-line',
    title: 'Profile',
    to: '/profile',
  },
  {
    type: 'navItem',
    icon: 'ri-settings-4-line',
    title: 'Settings',
    to: '/settings',
  },
  { type: 'divider' },
]

function handleLogout() {
  useCookie('accessToken').value = null
  useCookie('userData').value    = null
  window.location.href = '/login'
}
</script>

<template>
  <VBadge
    dot
    bordered
    location="bottom right"
    offset-x="3"
    offset-y="3"
    color="success"
  >
    <VAvatar
      class="cursor-pointer"
      color="primary"
      variant="tonal"
      size="38"
    >
      <!-- Show initials instead of a hardcoded image -->
      <span class="text-sm font-weight-medium">{{ avatarText(displayName) }}</span>

      <!-- SECTION Menu -->
      <VMenu
        activator="parent"
        width="230"
        location="bottom end"
        offset="15px"
      >
        <VList>
          <!-- 👉 User Name & Role -->
          <VListItem>
            <template #prepend>
              <VListItemAction start>
                <VBadge
                  dot
                  location="bottom right"
                  offset-x="3"
                  offset-y="3"
                  color="success"
                >
                  <VAvatar
                    color="primary"
                    variant="tonal"
                  >
                    <span class="text-sm font-weight-medium">{{ avatarText(displayName) }}</span>
                  </VAvatar>
                </VBadge>
              </VListItemAction>
            </template>

            <h6 class="text-sm font-weight-medium">
              {{ displayName }}
            </h6>
            <VListItemSubtitle class="text-capitalize text-disabled">
              {{ displaySubtitle }}
            </VListItemSubtitle>
          </VListItem>

          <PerfectScrollbar :options="{ wheelPropagation: false }">
            <template
              v-for="item in userProfileList"
              :key="item.title ?? item.type"
            >
              <VListItem
                v-if="item.type === 'navItem'"
                :to="item.to"
              >
                <template #prepend>
                  <VIcon
                    :icon="item.icon"
                    size="22"
                  />
                </template>
                <VListItemTitle>{{ item.title }}</VListItemTitle>
              </VListItem>

              <VDivider
                v-else
                class="my-1"
              />
            </template>

            <VListItem>
              <VBtn
                block
                color="error"
                append-icon="ri-logout-box-r-line"
                @click="handleLogout"
              >
                Logout
              </VBtn>
            </VListItem>
          </PerfectScrollbar>
        </VList>
      </VMenu>
      <!-- !SECTION -->
    </VAvatar>
  </VBadge>
</template>