export interface Contact {
  id: number
  full_name: string
  email: string
  phone: string
  company_name: string
  job_title: string | null
  notes: string | null
  owner_id: number
  open_deal_count: number
  created_at: string
  updated_at: string
}

export interface ContactInput {
  full_name: string
  email: string
  phone: string
  company_name: string
  job_title?: string | null
  notes?: string | null
  owner_id: number
  confirm_duplicate?: boolean
}

export interface PageMeta {
  current_page: number
  total: number
  per_page: number
}

export interface DuplicateWarning {
  message: string
  existing_contact_id: number
}

export interface BlockedDeletion {
  message: string
  open_deal_ids: number[]
}
