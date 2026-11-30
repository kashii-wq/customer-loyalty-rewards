# Manual Test Plan

Record actual results after running the application. Do not mark tests passed until executed.

| Test | Steps | Expected result | Actual result |
|---|---|---|---|
| Customer registration | Register with valid name/email/password | Account created | Pending |
| Duplicate email | Register same email again | Database rejects duplicate | Pending |
| Customer login | Sign in with valid customer credentials | Customer dashboard opens | Pending |
| Invalid login | Use incorrect password | Error message | Pending |
| Admin login | Use admin credentials after setup | Admin dashboard opens | Pending |
| Generate code | Admin generates 2 codes | Two unique unused codes appear | Pending |
| Redeem valid code | Customer enters unused code | Points added once | Pending |
| Reuse code | Submit same code again | Rejected; no extra points | Pending |
| Invalid code | Submit random code | Rejected | Pending |
| Reward redemption | Redeem reward with enough points | Points deducted and request recorded | Pending |
| Insufficient points | Redeem expensive reward | Rejected | Pending |
