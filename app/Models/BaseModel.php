<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * أساس النماذج. لا نستخدم $request->all() في أي مكان؛ تُمرَّر الحقول المتحقق منها صراحةً،
 * لذلك لا يمكن تغيير النادي أو الصلاحيات عبر حقول الطلب.
 */
abstract class BaseModel extends Model
{
    protected $guarded = [];

    /** أعمدة *_at تعامل كتواريخ وقت و *_on كتواريخ يوم تلقائيًا. */
    public function getDates()
    {
        $dyn = array_filter(array_keys($this->attributes), fn ($k) => str_ends_with($k, '_at') || str_ends_with($k, '_on'));

        return array_values(array_unique(array_merge(parent::getDates(), $dyn)));
    }
}
